# Changes

## 1.2.1

- After a tool is turned on or off, the page stays at its card, with the answer and the *Settings* button there. Before, it went back to the top.
- Transparency card: an article whose review was completed in OJS gets the full card even when it was submitted and published on the same day. Before, readers were told that it had not gone through the online review. If you let articles without a completed review have the card, this holds for them too: only a submission date after the publication date keeps the card away.
- The page about the full manager has a drawing for every one of its tools, in the language of the page, sharp at every size and with invented data. Before, 41 tools had a picture, all in Arabic. The package is about half as large.
- Affiliation suggestions: names with an apostrophe (Xi'an, L'Aquila, King's College) are found again, and so is a name with a word more than the register has (“Tikrit University, Iraq”).
- README says more exactly what Crossref and ROR see.

## 1.2.0

- Mini Manager counts the journals that use it: once a week a random number and the versions of Mini Manager, OJS and PHP go to manager.isnra.net. No name and no address of the journal. The first count leaves a day after installing, one button stops it, and nothing is sent where `config.inc.php` has `enable_beacon = Off` or `sandbox = On`.
- Only if a journal manager agrees, the report also holds the name and address of the journal, the tools that are on, and the type and place of faults in our code. The consent can be taken back at any time; the server is then asked to delete what it had.
- The package is smaller than 2 MB, so that it can be uploaded where PHP keeps its usual limit.
- The folders that Mini Manager makes for its own files are closed to other accounts of the server (mode 0700). If a second account has to read them, for example for backups of these files alone, give it access again.
- Affiliation suggestions from ROR appear while a word is still being typed; before, ROR found only whole words.
- With Bootstrap 3, larger letters no longer make the page wider than the window, and the title of the highlights has the size of a title.

## 1.1.0

Five more free tools, each off until you turn it on:

- PDF reader in the article page, with search, zoom and full screen. The paper shows itself when the reader of the page comes near it; a setting brings a button back, and telephones keep the button.
- Accessibility: options for readers, repairs of the page, a check of the journal's pages, a statement.
- Highlights above the abstract, written by authors in the submission form.
- Crossref readiness: what has to be completed before a deposit.
- Affiliation suggestions from ROR.

Every tool says to journal managers what the full manager adds and how to reach us; the button that hides the page about the full manager hides this too.

## 1.0.3

- A designed look for the tools on the article page, in the colour of the journal: cards for related articles, the citation and the transparency card, a frame for each reference and a button for each added DOI link. One switch on the first page brings the plain look back. It adds no files, and opening an article was as quick as before in our measurement.
- Four looks for the keyword cloud: coloured, buttons, dark panel, bars with numbers. Small buttons let readers change the look for themselves; the choice stays in their browser. They appear after the update; the settings of the cloud turn them off.
- With the designed look an English reference reads from left to right on an Arabic page, and an Arabic one from right to left on an English page.
- White letters stay readable when the colour of a journal is a light one, such as yellow.

## 1.0.2

- The first page always says that the old plugins have to be turned off: their names as OJS shows them, whether each is on in the journal, and how to turn one off.
- The settings of a tool open under it on the first page and close when they are saved. Before unsaved changes are left it asks; a search that is running goes on while the settings are closed.
- The transparency note, and the line for managers under the card, keep the side margin of the article page.
- The WhatsApp number for the full manager is written out beside its button.
- Room around the message after a button was pressed; Arabic numbers with the right noun on the page of the transparency card.

## 1.0.1

The texts say that settings move to OJS Manager 1.137.0 or later by themselves. Nothing else has changed.

## 1.0.0

First version: related articles, keyword cloud, citation formats, reference links, transparency card. OJS 3.4 and 3.5, English and Arabic.
