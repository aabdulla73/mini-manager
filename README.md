# Mini Manager

![Mini Manager: ten light tools for OJS 3.4 and 3.5, on an article page](docs/images/01-banner.webp)

Ten light tools for **Open Journal Systems (OJS) 3.4 and 3.5**: five in place of six older plugins, and five that OJS itself does not have. In English and Arabic. Free software (GPL v3).

## Five tools in place of older plugins

Some older plugins do their whole work while the reader waits, and the wait grows with the archive. Mini Manager does it once, mostly in the background, and keeps the result for every reader.

| Tool | In place of | What we found in the old plugin | Here |
|---|---|---|---|
| **Related articles** | Recommend Articles by Author, Recommend Similar Articles | They search the whole journal each time an article is opened: +2.6 s (similar), +0.25 s (same author) | Lists are prepared in the background; no delay we could measure |
| **Keyword cloud** | Keyword Cloud | Reads the keywords article by article while the reader waits: 2 s at the first visit, and 4.1–4.3 s at every visit when the journal has no keywords in the language of the page | One question to the database counts the whole journal, once a day and after you publish |
| **Citation formats** | Citation Style Language | Hardly slow (+0.02 s), but puts about 24 addresses into every article, which search robots open one by one | Each citation is written once and kept; no extra addresses |
| **Reference links** | Crossref Reference Linking | Not slow (+0.02 s), but links come only after a deposit with the journal's Crossref password, and a wrong link cannot be removed | Links are found in the background without a password; one click removes a wrong one for good |
| **Transparency card** | Publication Facts Label | Depends on a server outside the site: in our test (version 1.1.1.4) the article page failed when that server did not answer and the stored copy was older than a day | Everything comes from the journal's own records; you choose which articles show the card |

![Seconds that three older plugins added to one article page: 4.3, 2.6 and 0.25. Mini Manager: no delay we could measure](docs/images/02-speed.webp)

**How we measured:** a test site with OJS 3.4.0-13 and about 2,000 articles, each plugin alone; the page itself takes 0.04 s there. Figures on your site depend on the archive and the server. These plugins have served journals well for years, and newer versions may behave differently: measure on your own site.

## Five more tools

| Tool | What it does |
|---|---|
| **PDF reader in the page** | The paper shows itself inside the article page, or opens with a button if you prefer that (on telephones always with the button): search in the text, zoom, full screen, English and Arabic. The file, and the pdf.js library that shows it, are loaded only when the reader comes near that place of the page or presses the button. It counts as a download only when it is really read |
| **Accessibility** | A button with options for readers (larger text, contrast, spacing, underlined links, no motion, a reading line), repairs of common faults as the page loads, a check of the journal's pages, and a statement ready to publish. It is a help, not a certificate of conformity |
| **Highlights** | 3 to 5 short points above the abstract. Authors write them while they submit; editors can change them |
| **Crossref readiness** | Says, before the deposit, what Crossref would refuse or what is missing, article by article. It reads the site alone and deposits nothing |
| **Affiliation suggestions** | Names of institutions from the Research Organization Registry (ROR) while somebody types an affiliation in the registration, profile and contributor forms. The contributor form of OJS 3.5 has such a list already, and keeps it |

## Pictures

From a test journal, with invented articles.

![Transparency card, highlights, citation, keyword cloud and related articles](docs/images/03-article.webp)

![The PDF reader inside the article page](docs/images/04-reader.webp)

![The accessibility options for readers and the check for editors](docs/images/05-accessibility.webp)

![Crossref readiness: what each article lacks](docs/images/06-crossref.webp)

![The first page of Mini Manager in the dashboard](docs/images/07-dashboard.webp)

## Install

1. In the dashboard: *Settings > Website > Plugins > Upload a New Plugin*, and choose `miniManager-<version>.tar.gz` from the [releases page](https://github.com/aabdulla73/mini-manager/releases) (not GitHub's own “Source code” archive, whose folder has another name).
2. Turn on **Mini Manager**, and open it from the side menu.
3. Turn on the tools you want. Each is off until you do. While an old plugin for the same work is on, the page says so and offers a button to turn it off, and another to turn it back on.

It needs OJS 3.4 or 3.5 and the PHP version that OJS asks for. It changes no file of OJS and adds no table to the database. The tool *Citation formats* uses the citation library in the folder of the plugin *Citation Style Language*, which comes with OJS: turn that plugin off, but do not delete it.

## What leaves your site

**The count of journals.** Once a week (the server may ask for another interval, between 1 and 30 days), for each journal where it is on, Mini Manager sends this to `manager.isnra.net`, the server of its author: a random number made for this purpose, and the versions of Mini Manager, OJS and PHP. The name and the address of the journal are not in it; as with any connection, that server sees the network address of yours. It starts by itself, a day after installing. *Send nothing at all*, on the first page of the plugin or under *About*, stops it and asks the server to delete what it has. Nothing is sent where `config.inc.php` has `enable_beacon = Off` or `sandbox = On`.

**The full report, only if a journal manager agrees.** The same page asks whether the report may also hold the name and address of the journal, the names of the tools that are on, whether OJS Manager is installed, and the faults of these tools: the type of an error, its place in our code and how often it came. Names of people, articles, e-mail addresses and the texts of errors are never sent. The address is the one under which the manager agreed; on a copy of the site under another address the question is asked again. The consent can be taken back there at any time: then the server is asked to delete that record, and the count goes on under a new number. While it lasts, the address `<journal>/minimanager/report` answers a question of the server with a checksum, which proves that the report came from this journal.

What is sent is written in `classes/Reports.php`.

Two tools ask an outside service; both are off until you turn them on.

- *Reference links* sends the text of a reference, and the contact address of the journal, to `api.crossref.org` to find the DOI. For an article that has a DOI itself, this DOI is sent too, to read the list of references that Crossref already holds. You can switch the search off in the settings of the tool. While the tool is on, the references of an article are also added to the deposits that OJS itself sends to Crossref, unless you switch that off in its settings.
- *Affiliation suggestions* sends what is typed in the field, from three letters on, from the browser of the person who types to `api.ror.org`. As with any request, that service sees the network address of the browser. It also sees the address of your site (`https://journal.example.org`), but not which page was open. A line under the list says where the text goes.

The accessibility check opens only pages at the addresses in your `config.inc.php`.

## The full manager

Mini Manager is a small part of **OJS Manager**, a paid product by the same author. One page of this plugin says what the full manager does, and each tool has a line on what the full manager adds and how to reach us. Only people who can open this plugin see them, never readers. They are stored in the plugin, load nothing from outside, and one button hides them all. Its pictures are drawings with invented data.

To move to the full manager, delete nothing first: install it while Mini Manager works. A tool that runs there stands aside here by itself, so readers never see it twice, and comes back if the full manager is removed. From version 1.137.0 of OJS Manager on, the settings of the first five tools move there by themselves; the other five are turned on there with one press each, and the highlights of your articles are kept as they are. See [docs/MOVING.md](docs/MOVING.md).

## Notes

- Tests: `tests/` (PHP and Playwright scripts for a throwaway OJS site).
- Written with the help of AI (Claude, by Anthropic), then tested on OJS 3.4.0-13 and 3.5.0-7.
- The icons are from [Lucide](https://lucide.dev) (ISC licence) and Feather (MIT licence): see [docs/ICONS-LICENSE.txt](docs/ICONS-LICENSE.txt).
- The PDF reader uses [pdf.js](https://github.com/mozilla/pdf.js) (Apache licence 2.0); its licences are in `js/pdfjs/`.
- Developed by Dr. Aziz I. Abdulla. Licence: [GNU GPL v3](LICENSE).
- Not affiliated with the Public Knowledge Project.
