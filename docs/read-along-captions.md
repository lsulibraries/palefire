# Read-along captions: how they are made and how to redo them

The oral history exhibitions, the What Endures podcast and the Mossville Full Interviews all light their text a phrase at a time from WebVTT files. This note records how those files are made, what was learned re-timing the exhibitions on 2026-12-08, and the steps to give the podcast and the Full Interviews the same treatment later.

## The scripts

| Script | Makes | Served from | Ships with |
|---|---|---|---|
| `scripts/palefire_oral_history_vtt.py` | Exhibition clips: `scripts/data/<exhibition>-vtt/<clip>.vtt` | Beside each clip, `public://exhibitions/<folder>/audio/` | A copy into the files folder (`git pull` alone does nothing) |
| `scripts/palefire_podcast_vtt.py` | What Endures: `transcripts/podcast/<SoundCloud track id>.vtt` | The theme | `git pull` + `drush cr` |
| `scripts/palefire_interviews_vtt.py` | Mossville Full Interviews: `transcripts/mossville-interviews/<tape>.vtt` | The theme | `git pull` + `drush cr` |

All three are dev-only. The podcast and interviews scripts import `palefire_oral_history_vtt.py` (as `shared`) for `sentences()`, `phrases()`, `norm()` and, for the podcast's written excerpts, `align()`.

The cue text is always the published text, never Whisper's (except the podcast's `<c.auto>` stretches, which have no written text). Whisper only supplies the times: its words are lined up with the text by `difflib`, and words it didn't hear get times spread between their heard neighbors. The page finds each cue's words in the transcript (`phrasesOf()` in `js/exhibition.js`), so a cue's text must match the page's text exactly, punctuation included.

## Setup

Python 3.10 or later, ffmpeg on PATH, and a throwaway venv outside the repo:

```bash
py -3 -m venv venv
venv/Scripts/python -m pip install faster-whisper pypdf
```

Whisper `small.en`, int8 on the CPU with 8 threads, ran at about 6.4 times real time on 2026-12-08. Each script caches Whisper's words beside the audio as `<name>.words.json`, so a re-run only re-aligns, which takes seconds.

## How a transcript becomes phrases

1. `sentences()` splits each paragraph at sentence ends, keeping ". . ." and abbreviations whole. `spoken()` drops the speaker label ("RIVERS:").
2. `phrases()` splits any sentence over `MAX_WORDS` (12). Where it may break comes from `_breaks()`: never inside [brackets] or (parentheses) or a spaced ellipsis, and never after a word in `LEANING_WORDS` ("the", "of", "would", every clause word) unless punctuation follows it. It prefers punctuation (comma, semicolon, colon, dash, ". . ."), then a word in `CLAUSE_WORDS` ("and", "but", "because", "when"), and splits between any other two words only past 15 words; the break nearest the middle wins, at least `MIN_WORDS` (4) a side.
3. `slow_phrases()` (needs Whisper's words) splits again any phrase heard over `MAX_SECONDS` (5): at its longest pause after punctuation or before a clause word (at least `MIN_PAUSE`, 0.4s), else at a pause of 0.8s between other words (not before "of" or "to"), else at a pause of `LONG_PAUSE` (1.5s) even after a leaning word, since the speaker stopped there, else at the punctuation or clause break nearest the middle. At least `MIN_SLOW_WORDS` (3) a side.
4. `align()` times the cues; each holds until the next starts, so the light never blinks off mid-pause.

**Whisper stretches a word's end time over the silence after it** ("thing" 4.2–6.8s, then "that" at 6.8s). So pauses are measured from word start to word start, less `SECONDS_PER_LETTER` (0.07s) per letter of the earlier word. Measuring end to start finds almost no pauses.

## What the 2026-12-08 exhibition run gave

307 clips in 12 exhibitions (Woven's two kept their old timing: no audio on hand). 6,763 cues became 10,518: median 8 words and 2.8s lit, the longest 15 words, 0.5% lit over 8s (was 15%). Whisper matched at least 60% of every clip's words. Cue starts that existed before didn't move (0.00s at the median), so the timing itself was already right; only the cuts changed.

Audio and cached words: `_reference/Oralhistory Exhibitions/presentations/<X>-web/audio/` (Mossville's 70 clips in `mossvilleexhibit-web-16/upload/`). `_reference/` is not in git. Clip files use `_` where the published names use `-`; match on the name with `_` turned into `-`. A few names appear in several folders; the right copy is the one whose length matches the old VTT's last cue.

### The text source: the live page

`palefire_oral_history_vtt.py --page` wants the exhibition page as published, because the page's wording is what the cues must match. 31 clips' transcripts had been corrected on the page after their timings were made (a word or two each); the old VTTs still had the old words, so those phrases never lit. Always compare first: for every clip, the page's words against the VTT's words. In a page, a clip is `[data-pf-audio]` (its `data-pf-timings` URL) followed by its `.field--name-field-audio-transcript`, whose `<p>` texts are the transcript.

Where the page and the old VTT matched word for word, the rebuild took the old VTT's cue text (rejoined into sentences where a cue ended in a comma); for the 31 that differed, the page's paragraphs. Rebuild from the captions as they were before the run (commit `26d8109`'s parent), not from already re-split files, so the result doesn't depend on how many times it has run.

### Rebuild loop

```python
import palefire_oral_history_vtt as ohv   # with scripts/ on sys.path
words = json.load(open(audio.with_suffix('.words.json')))
units = [s for p in paragraphs for s in ohv.sentences(ohv.spoken(p))]
cues = [p for u in units for p in ohv.phrases(u)]
cues = ohv.slow_phrases(cues, words)
timings, share = ohv.align(cues, words)          # share < 0.6: check by ear
vtt_path.write_text(ohv.vtt(cues, timings), encoding='utf-8', newline='\n')
```

The script's own `main()` does the same from `--page`. Writing 300 files while an editor has the folder open can hit a transient Windows lock (`OSError: [Errno 22]`); retry the write after a second.

### Checks before handing over

- The cues joined equal the source text joined (nothing lost, nothing reordered); for page text, every cue found in order in its paragraphs.
- Cue starts never go backward, ends after starts, none past the clip's length (ffprobe).
- Cue starts that existed in the old file moved by about 0 (repeated short replies like "Yeah." match the wrong occurrence; ignore those).
- Words per cue and seconds lit: median, 90th percentile, share over 8s.
- After deploy, on each exhibition page: every clip's `data-pf-timings` has `?v=`, and every cue's words are found in its transcript with the page's own pattern (escape the text, `\s+` for spaces).

### Deploy (exhibitions)

Each folder's files are copied beside its clips; the `?v=` on the timing URL is the file's date (`palefire_preprocess_paragraph__exhibit_audio()`), so `drush cr` after the copy makes browsers fetch the new files.

| `scripts/data/` | `public://exhibitions/…/audio/` |
|---|---|
| boycott-vtt | boycott |
| dntume-vtt | do-not-tear-up-my-earth |
| football-vtt | tiger-stadium |
| graphicdesign-vtt | graphic-design |
| gu272-vtt | georgetown-272 |
| jf-vtt | jazzfest |
| klsu-vtt | klsu |
| lady-vtt | lady-in-the-south |
| lsuag-vtt | cooperative-extension |
| mossville-vtt | mossville |
| rpoe-vtt | integrating-lsu |
| storm-vtt | tempests |
| woven-vtt | woven |

## What Endures (the podcast)

State before 2026-12-08: `transcripts/podcast/` had 28 episodes, 7,371 cues, median 10 words, 3% over 8s. The MP3s and their cached words are not in the repo; they are kept in `_reference/podcast/audio/` (`<track>.mp3`, `<track>.words.json`), with the SoundCloud feed saved as `_reference/podcast/sounds.rss` (all 34 items) and `sounds-recent.rss` (the 14 from 2015 on). `--download` fetches missing MP3s from the feed; tracks under 240 seconds (staff intros, which the site hides) are skipped.

The captions hold 498 proofreading fixes (`scripts/data/podcast-vtt-fixes.tsv`), so they are **re-split, not rebuilt**: `--resplit` reads each episode's VTT from `--out`, keeps its text and its speakers, splits it again (`sentences()`, `phrases()` at 12 words, `slow_phrases()`) and times the pieces on the cached Whisper words. Cues the old build cut at a comma are joined back first, but only where the first held until the next began: automatic captions also end at commas before long silences (music), and joining across those gives a phrase lit for 20 seconds. Each piece then starts within the old cue its first word came from, since those times were right; without that, a word Whisper didn't hear takes a time spread back to the last word it did hear, across any music between (one phrase started 84 seconds early).

Always re-split from the captions as committed (`git checkout HEAD -- transcripts/podcast/` first if a run was made), not from already re-split files.

```bash
# 1. cache the words (skips cached tracks; can be stopped and resumed)
venv/Scripts/python -u scripts/palefire_podcast_vtt.py --feed _reference/podcast/sounds-recent.rss --audio _reference/podcast/audio --download --transcribe-only
# 2. re-split the captions that have cached words (others print "skip")
venv/Scripts/python scripts/palefire_podcast_vtt.py --feed _reference/podcast/sounds-recent.rss --audio _reference/podcast/audio --out transcripts/podcast --resplit
```

Checks: the words of each file before and after are the same, in order, with the same speaker each; starts never go backward and cues never overlap; the first block (the NOTE title and source) is unchanged; the last cue ends where it did. The files ship with the theme (`git pull` + `drush cr`).

A fresh build (no `--resplit`) now also splits at 12 words (`shared.MAX_WORDS = 12`, `MAX_AUTO = 12`), but it re-transcribes the automatic text and reapplies the fixes, which may miss where a phrase moved; prefer `--resplit` for episodes already proofread.

Done 2026-12-08 for all 28 episodes (`sounds.rss`): 7,371 cues became 9,222, median 8 words, 0.4% lit over 8s (was 3%). Thirteen cues stay lit over 12s; all were already that long, in written excerpts whose wording differs from the tape (the alignment has nothing to hold on to). Fix those by ear in the VTT. Then check a few episodes in the docked player (its transcript rebuilds paragraphs from `<v Name>`).

## Later: the Full Interviews

State on 2026-12-08: `transcripts/mossville-interviews/` has 72 tapes, 78,375 cues, median 7 words, 9% over 8s. Only 11 of 72 tapes have Whisper words cached (`_reference/Oralhistory Exhibitions/presentations/mossvilledirectory/audio/*.words.json`); the rest are timed from the transcriber's [mm:ss] marks alone, which is the bigger accuracy problem. About 81.5 hours of audio: at 6.4 times real time, about 13 hours of Whisper.

1. Cache the words in the background (it skips cached tapes, so it can be stopped and resumed): `venv/Scripts/python scripts/palefire_interviews_vtt.py --dir "_reference/Oralhistory Exhibitions/presentations/mossvilledirectory" --transcribe-only --threads 8`
2. The script already calls `shared.phrases()`, so the next normal run (no flags) splits at 12 words with the new rules.
3. It has its own `align()` (Whisper lined up stretch by stretch between the [mm:ss] marks), so `slow_phrases()` isn't wired in. To add it, run `shared.slow_phrases()` on each block's cue texts with the Whisper words of that block's stretch before timing, keeping the block's `<v NAME>` / `<c.p>` marker on its first piece.
4. Check each tape's "matched" share (60% or more, else listen) and the mark drift it prints, then hand over a commit of the changed VTTs: they ship with `git pull` (`ExhibitInterviews` adds the file's date as `?v=`).
