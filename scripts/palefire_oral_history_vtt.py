"""Time an exhibition's oral history transcripts to their audio.

Writes one WebVTT file per clip, one cue per phrase, named after the clip
(01-helen-bradley.m4a -> 01-helen-bradley.vtt). Each cue's text is the
transcript's own wording, so js/exhibition.js can find it in the page and
light it while that phrase is heard. Whisper only supplies the timing:
its words are lined up with the transcript's, and the transcript wins.

Dev-only, never deployed. Needs Python 3.10+, ffmpeg on PATH and
faster-whisper:

  py -m venv venv
  venv/Scripts/python -m pip install faster-whisper
  venv/Scripts/python scripts/palefire_oral_history_vtt.py \
    --page mossville.html --audio audio/ --out scripts/data/mossville-vtt/

--page is the exhibition page's saved HTML (the transcripts as published);
--audio holds the clips under their published file names. Whisper's words
are cached next to each clip (.words.json), so re-runs only re-align.
"""

import argparse
import difflib
import html
import json
import re
import subprocess
import sys
from pathlib import Path

# A phrase longer than this is split: a caption is read in a glance.
MAX_WORDS = 12
# Neither side of a split is shorter than this.
MIN_WORDS = 4
# A phrase heard over more than this many seconds is split again at its
# longest pause (slow_phrases()), leaving MIN_SLOW_WORDS words a side.
MAX_SECONDS = 5.0
MIN_PAUSE = 0.4
MIN_SLOW_WORDS = 3
SECONDS_PER_LETTER = 0.07
LONG_PAUSE = 1.5
# Words a clause starts with: a phrase may break before one.
CLAUSE_WORDS = {'and', 'but', 'or', 'so', 'because', 'cause', 'when', 'where', 'which', 'who', 'whose', 'if', 'then', 'until', 'while', 'after', 'before', 'since', 'though', 'although', 'unless', 'whether'}
# Words that lean on the next one: a phrase never ends on one.
LEANING_WORDS = {'the', 'a', 'an', 'of', 'to', 'in', 'on', 'at', 'for', 'with', 'from', 'by', 'into', 'about', 'as', 'my', 'his', 'her', 'their', 'our', 'your', 'this', 'these', 'those', 'some', 'any', 'no', 'i', 'we', 'he', 'she', 'they', 'was', 'is', 'were', 'are', 'am', 'be', 'been', 'being', 'do', 'did', 'does', 'would', 'could', 'will', 'can', 'had', 'have', 'has', 'go', 'get', 'going', 'not', 'very', 'just', 'really', 'more', 'most', 'that', 'than', 'like', 'through'} | CLAUSE_WORDS
ABBREVIATIONS = {'mr', 'mrs', 'ms', 'dr', 'st', 'sr', 'jr', 'mt', 'ft', 'vs', 'no'}


def clips_from_page(page):
    """Yield (audio file name, [paragraph text]) for each clip on the page."""
    for block in re.split(r'<div class="pf-audio" data-pf-audio>', page)[1:]:
        src = re.search(r'<source src="([^"]+)"', block)
        body = re.search(r'field--name-field-audio-transcript[^>]*>(.*?)\n', block, re.S)
        if not src or not body:
            continue
        paragraphs = []
        for p in re.findall(r'<p[^>]*>(.*?)</p>', body.group(1), re.S):
            text = html.unescape(re.sub(r'<[^>]+>', '', p))
            text = re.sub(r'\s+', ' ', text).strip()
            if text:
                paragraphs.append(text)
        yield Path(src.group(1)).name, paragraphs


def spoken(paragraph):
    """The paragraph without its speaker label ("CHELSEA ARSENEAULT: ",
    "HUBER “MICKEY” SMITH Sr.: "), which nobody says. A paragraph that is
    only a name (no lowercase) is all label."""
    if not re.search(r'[a-z]', paragraph.replace('Sr.', '').replace('Jr.', '')):
        return ''
    return re.sub(r'^[A-Z][A-Z .“”"\'’\-]*(?:[SJ]r\.?)?:\s+', '', paragraph)


def sentences(paragraph):
    """Split a paragraph into sentences, keeping ". . ." and "Mr." whole."""
    out, start = [], 0
    for m in re.finditer(r'[.!?]["”’)]*\s+(?=["“‘(]?[A-Z0-9])', paragraph):
        before = paragraph[:m.start()]
        word = re.search(r'(\S+)$', before)
        word = word.group(1).lower().strip('"“(') if word else ''
        # ". . ." (a spaced ellipsis) and abbreviations don't end a sentence.
        if paragraph[m.start()] == '.' and (before.endswith(' ') or before.endswith('.') or word in ABBREVIATIONS or re.fullmatch(r'[a-z]', word)):
            continue
        out.append(paragraph[start:m.end()].strip())
        start = m.end()
    out.append(paragraph[start:].strip())
    return [s for s in out if s]


def _breaks(words, leaning=False):
    """Where a list of words may break: [(index of the word after the break,
    'punctuation' | 'clause' | 'any' | 'leaning')]. Never inside [brackets]
    or (parentheses) or a spaced ellipsis, and after a word that leans on
    the next ("the", "of", "would") only with punctuation after it, or as
    'leaning' when asked for."""
    bare = [re.sub(r'[^a-z]', '', w.lower()) for w in words]
    depth = [0]
    for w in words:
        depth.append(depth[-1] + w.count('[') + w.count('(') - w.count(']') - w.count(')'))
    out = []
    for i in range(1, len(words)):
        if words[i] == '.' or depth[i] > 0:
            continue
        # A comma, semicolon, colon or dash, or a spaced ellipsis (". . .").
        if words[i - 1] == '.' or re.search(r'[,;:\u2014\u2013\u2026]["\u201d\u2019)]?$', words[i - 1]):
            out.append((i, 'punctuation'))
        elif bare[i - 1] not in LEANING_WORDS:
            out.append((i, 'clause' if bare[i] in CLAUSE_WORDS else 'any'))
        elif leaning:
            out.append((i, 'leaning'))
    return out


def phrases(sentence):
    """Split an overlong sentence into phrases of about MAX_WORDS, as evenly
    as its own breaks allow: at punctuation first, then before a word that
    starts a clause ("and", "because"), and only past MAX_WORDS + 3 between
    any two other words (_breaks())."""
    words = sentence.split(' ')
    if len(words) <= MAX_WORDS:
        return [sentence]
    middle = len(words) / 2
    best = None
    for i, kind in _breaks(words):
        if i < MIN_WORDS or i > len(words) - MIN_WORDS:
            continue
        if kind == 'punctuation':
            cost = 0
        elif kind == 'clause':
            cost = 3
        elif len(words) > MAX_WORDS + 3 and re.sub(r'[^a-z]', '', words[i].lower()) not in ('of', 'to'):
            cost = 8
        else:
            continue
        # Off the middle costs up to 5: a comma a few words off beats a
        # clause word in the middle.
        cost += 10 * abs(i - middle) / len(words)
        if best is None or cost < best[0]:
            best = (cost, i)
    if best is None:
        return [sentence]
    cut = best[1]
    return phrases(' '.join(words[:cut])) + phrases(' '.join(words[cut:]))


def norm(word):
    return re.sub(r"[^a-z0-9']", '', word.lower().replace('’', "'")).strip("'")


def transcribe(model, clip):
    cache = clip.with_suffix('.words.json')
    if cache.exists():
        return json.loads(cache.read_text(encoding='utf-8'))
    # ffmpeg decodes (16 kHz mono float), sidestepping PyAV version clashes.
    import numpy
    pcm = subprocess.run(['ffmpeg', '-v', 'error', '-i', str(clip), '-ac', '1', '-ar', '16000', '-f', 'f32le', '-'], capture_output=True, check=True).stdout
    segments, _ = model.transcribe(numpy.frombuffer(pcm, numpy.float32), language='en', word_timestamps=True, beam_size=5, condition_on_previous_text=False)
    words = [{'w': w.word.strip(), 's': round(w.start, 3), 'e': round(w.end, 3)} for seg in segments for w in seg.words]
    cache.write_text(json.dumps(words), encoding='utf-8')
    return words


def word_times(cue_texts, words):
    """Time every word of the cues: ([(start, end)] per word that has
    letters or digits, [its cue's index], share of words matched).
    Whisper's words are lined up with the cues'; unheard words take times
    spread evenly between their heard neighbors."""
    tokens, owner = [], []
    for i, text in enumerate(cue_texts):
        for w in text.split(' '):
            if norm(w):
                tokens.append(norm(w))
                owner.append(i)
    heard = [norm(w['w']) for w in words]
    times = [None] * len(tokens)
    matcher = difflib.SequenceMatcher(None, tokens, heard, autojunk=False)
    matched = 0
    for a, b, size in matcher.get_matching_blocks():
        for k in range(size):
            times[a + k] = (words[b + k]['s'], words[b + k]['e'])
            matched += 1
    # Unheard words take times spread evenly between their heard neighbors.
    end_of_audio = words[-1]['e'] if words else 0.0
    known = [i for i, t in enumerate(times) if t]
    for i, t in enumerate(times):
        if t:
            continue
        prev = max((k for k in known if k < i), default=None)
        nxt = min((k for k in known if k > i), default=None)
        lo = times[prev][1] if prev is not None else 0.0
        hi = times[nxt][0] if nxt is not None else end_of_audio
        span = (nxt if nxt is not None else len(times)) - (prev if prev is not None else -1)
        step = (hi - lo) / span
        at = lo + step * (i - (prev if prev is not None else -1))
        times[i] = (at - step, at)
    return times, owner, matched / max(len(tokens), 1)


def align(cue_texts, words):
    """Return [(start, end)] per cue, and the share of words matched."""
    times, owner, share = word_times(cue_texts, words)
    starts, ends = {}, {}
    for t, i in zip(times, owner):
        starts.setdefault(i, t[0])
        ends[i] = t[1]
    out, floor = [], 0.0
    for i in range(len(cue_texts)):
        start = max(starts.get(i, floor), floor)
        out.append([start, max(ends.get(i, start), start + 0.2)])
        floor = start
    # A phrase holds until the next one starts, so the light never blinks off mid-pause.
    for i in range(len(out) - 1):
        out[i][1] = max(out[i + 1][0], out[i][0] + 0.2)
    return out, share


def slow_phrases(cue_texts, words):
    """Split each phrase heard over more than MAX_SECONDS (a slow speaker,
    long pauses) where _breaks() allows it and MIN_SLOW_WORDS stay a side:
    at the longest pause of MIN_PAUSE seconds or more after punctuation or
    before a clause word, else at the longest pause of twice that anywhere
    (not before "of" or "to"), or of LONG_PAUSE even after a leaning word
    (the speaker stopped there), else at the punctuation or clause break
    nearest its middle in time. Repeats until none is left.

    Whisper stretches a word's end over the silence after it, so a pause is
    measured from word start to word start, less SECONDS_PER_LETTER for each
    letter of the word before it."""
    for _ in range(4):
        times, owner, _ = word_times(cue_texts, words)
        out, changed, t = [], False, 0
        for text in cue_texts:
            ws = text.split(' ')
            spans = []
            for w in ws:
                spans.append(times[t] if norm(w) else None)
                t += 1 if norm(w) else 0
            heard = [(k, s) for k, s in enumerate(spans) if s]
            best = None
            if heard and heard[-1][1][1] - heard[0][1][0] > MAX_SECONDS:
                middle = (heard[0][1][0] + heard[-1][1][1]) / 2
                for i, kind in _breaks(ws, leaning=True):
                    if i < MIN_SLOW_WORDS or i > len(ws) - MIN_SLOW_WORDS:
                        continue
                    before = [(k, s) for k, s in heard if k < i]
                    after = [(k, s) for k, s in heard if k >= i]
                    if not before or not after:
                        continue
                    k, last = before[-1]
                    pause = after[0][1][0] - last[0] - SECONDS_PER_LETTER * len(norm(ws[k]))
                    if kind in ('punctuation', 'clause') and pause >= MIN_PAUSE:
                        rank = (0, -pause)
                    elif kind == 'any' and pause >= 2 * MIN_PAUSE and norm(ws[i]) not in ('of', 'to'):
                        rank = (1, -pause)
                    elif pause >= LONG_PAUSE:
                        rank = (1, -pause)
                    elif kind in ('punctuation', 'clause'):
                        rank = (2, abs(after[0][1][0] - middle))
                    else:
                        continue
                    if best is None or rank < best[0]:
                        best = (rank, i)
            if best:
                out += [' '.join(ws[:best[1]]), ' '.join(ws[best[1]:])]
                changed = True
            else:
                out.append(text)
        cue_texts = out
        if not changed:
            break
    return cue_texts


def stamp(seconds):
    ms = int(round(seconds * 1000))
    return f'{ms // 3600000:02d}:{ms // 60000 % 60:02d}:{ms // 1000 % 60:02d}.{ms % 1000:03d}'


def vtt(cue_texts, timings):
    lines = ['WEBVTT', '']
    for n, (text, (start, end)) in enumerate(zip(cue_texts, timings), 1):
        text = text.replace('&', '&amp;').replace('<', '&lt;').replace('>', '&gt;').replace('-->', '--&gt;')
        lines += [str(n), f'{stamp(start)} --> {stamp(end)}', text, '']
    return '\n'.join(lines)


def main():
    parser = argparse.ArgumentParser(description=__doc__.split('\n')[0])
    parser.add_argument('--page', required=True, type=Path)
    parser.add_argument('--audio', required=True, type=Path)
    parser.add_argument('--out', required=True, type=Path)
    parser.add_argument('--model', default='small.en')
    parser.add_argument('--only', help='Only this clip (file name).')
    args = parser.parse_args()

    from faster_whisper import WhisperModel
    model = WhisperModel(args.model, device='cpu', compute_type='int8')
    args.out.mkdir(parents=True, exist_ok=True)
    page = args.page.read_text(encoding='utf-8')
    for name, paragraphs in clips_from_page(page):
        if args.only and name != args.only:
            continue
        clip = args.audio / name
        if not clip.exists() or not paragraphs:
            print(f'skip  {name}: {"no audio" if paragraphs else "no transcript"}', file=sys.stderr)
            continue
        cue_texts = [p for para in paragraphs for s in sentences(spoken(para)) for p in phrases(s)]
        words = transcribe(model, clip)
        cue_texts = slow_phrases(cue_texts, words)
        timings, share = align(cue_texts, words)
        (args.out / clip.with_suffix('.vtt').name).write_text(vtt(cue_texts, timings), encoding='utf-8', newline='\n')
        flag = '' if share >= 0.6 else '  <- check by ear'
        print(f'{share:5.0%}  {len(cue_texts):3d} phrases  {name}{flag}', flush=True)


if __name__ == '__main__':
    main()
