# Oral History chart: where its years come from and how to recheck them

The Oral History drawer in the Collections cabinet on /v2/special ("Yours to Explore") draws a chart, "Remembered and recorded". Each series gets a gray line for the years its interviews remember, a dotted line for the wait, and gold bars for the years they were recorded. The drawer's fourth figure, **1870**, is the earliest year on that chart.

Everything is in `data/special-ledger.json`, under `rows["/v2/oralhistory"].cabinet`:

- `stats`: the four figures (figure, label, note).
- `chart.rows`: one entry per series, with `remembers: [from, to]` (optional), `recorded: [[from, to], ...]` and `tip`.
- `chart.note`: the sentence under the chart that says where the years come from. Keep it true when the sources change.

`palefire.theme` (the ledger's chart builder) sorts the rows by their first remembered year, or their first recorded year when `remembers` is missing, and draws no gray line for a series without `remembers`. A `remembers` range may overlap or end in the recorded years; the wait is only drawn when recording starts after the remembered years end. The changes ship with `git pull` and `drush cr`.

## Sources, in order of preference

1. **The Center's former series list (about 2016).** Each series had a coverage line (the years it remembers) and recording dates. 23 of the 28 rows come from it. A copy of that list, as read for the chart studies, is in `docs/mockups/oral-history-chart-studies/data.js` (`cov` is the coverage text, `c` the parsed coverage years, `when` and `r` the recording dates, `p` the narrators).
2. **FOCUS DATES in the interview abstracts.** Every abstract PDF opens with `INTERVIEW DATE`, `FOCUS DATES` and `ABSTRACT`. When the series list gives no coverage, use the widest span of focus dates across the series' abstracts, a decade like "1940s" counting from its first year to its last (1940 to 1949).
3. **The transcripts.** If no abstract is online, read the transcripts for the narrators' birth years and the earliest and latest years they describe from memory (not a parent's birth year they only report).
4. **The series description**, only as a last resort, and say so in the chart note. Otherwise leave `remembers` out.

## The five series dated on 2026-12-10

The former series list gave no coverage for these five.

| Series | `remembers` | Source | Interviews read |
|---|---|---|---|
| Baton Rouge Blues | 1960–1997 | Oscar Davis, T1095: FOCUS DATES 1960–1997 | 1 of 6 (the only one online) |
| Baton Rouge History and Culture | 1940–1989 | Richard Alden McEwen, all tapes: FOCUS DATES 1940s–1980s (marriage in 1943 to LSU's parking plan in 1982) | 1 of 5 (the only one online) |
| Brusly Centennial Oral History Project | 1940–1979 | Dolores Grimes, T1076: 1940s–1970s; Evanna Jackson-Hodges, T1075: 1950s–1960s | 2 of 46 (the only ones online) |
| Perique Tobacco | 1918–2000 | Transcripts of Percy Martin (born in Grand Point in 1918; tapes 1985–1989, June–August 2000) and Ray Martin (tape 1990), from the Louisiana Digital Library migration copies on the Libraries' staff drive. The old list's coverage said only "1990s and prior". | all 6 tapes |
| United Houma Nation | none | No interviews in Combined Search or in the migration copies; the description says only "the twentieth and twenty-first centuries". Left dated by its recordings. | 0 of 22 |

These ranges rest on few interviews. When more of a series comes online, widen its range to cover every abstract's focus dates.

## How to recheck or extend

1. **List a series' interviews.** Open `https://lib.lsu.edu/v2/search?mode=special&source[]=oral_histories&refine[]=oral_histories:series:<Series name>`. The Series filter shows how many interviews each series has online; each result links its abstract PDF.
2. **Read the focus dates.** Open each abstract PDF and read the FOCUS DATES line. Faster for a whole series: Combined Search indexes the PDFs' full text, and a result's "Found in the PDF" snippet shows the words around a match. Searching the series for `focus dates`, or for each year from 1880 to 2010 in turn (`q=1943`), shows the focus dates and every year an abstract names. The PDFs themselves are Word exports whose text a browser's PDF viewer won't copy out reliably, so the search snippets are the quicker route.
3. **For a series with no abstracts online,** look for its transcripts in the Louisiana Digital Library migration copies (one folder per collection, with an `-OBJ.pdf` transcript beside each recording). `pdftotext -layout` (Git for Windows includes it) turns them into text; search for "born" and for four-digit years, and skip the tape numbers in the headers (Perique's run 1985 to 1990 and look like years).
4. **Update `data/special-ledger.json`**: add or widen `remembers`, keep `recorded` in step with the INTERVIEW DATE lines, and reword `chart.note` if a source above changes which series are dated how.
5. **Check the 1870 figure**: it is the smallest `remembers[0]` in `chart.rows` (Michael Mulhern Centenarians Series, from the former series list). If an earlier year turns up, update the fourth stat in `stats` too.
6. Add the change to this page's table, then the README changelog and the redesign guide as usual.
