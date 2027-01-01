# How settings and data are kept

OJS Manager takes the settings of the first five tools over by itself from version 1.137.0 on. Those of the five tools of 1.1.0 have to be turned on there by hand for now. This page is for whoever wants to know what moves, or reads the data in another way.

`plugin_settings`, `plugin_name = minimanagerplugin`, one set per journal (`context_id`):

| Setting | Meaning |
|---|---|
| `relOn` `kwOn` `hcOn` `rlOn` `tcOn` | `'1'` when the tool is on: related articles, keyword cloud, citation formats, reference links, transparency card |
| `relCfg` `kwCfg` `rlCfg` `tcCfg` | the settings of the tool, JSON |
| `rdOn` `a11yOn` `highlightsOn` `crossrefCheckOn` `rorOn` | the same for the tools of 1.1.0: PDF reader, accessibility, highlights, Crossref readiness, affiliation suggestions |
| `rdAuto` | `'0'` when the PDF waits for the button; anything else, or no row, shows it by itself (since 1.1.0) |
| `a11yCfg` | JSON `{toolbar, fixes, side, link, extra_ar, extra_en, email}` (since 1.1.0) |
| `tcOverride` | JSON `{"submission id": "show" or "hide"}`, choices for single articles |
| `look` | `'0'` when the plain look was chosen for the article tools; anything else, or no row, is the designed look (since 1.0.3) |
| `rpCount` `rpFull` `rpId` `rpAt` | the weekly count (`'0'` = stopped), the full report (`'1'` = agreed, `'0'` = refused), its random number, and the address of the journal when it agreed (since 1.2.0). Not to be moved: a consent counts only where it was given |
| `hideFull` | `'1'` when the page about the full manager is hidden |

Since 1.0.3 `look` in `kwCfg` is one of `colours`, `pills`, `dark`, `bars`, `plain`, `list` (before it `cloud`, `plain`, `list`; `cloud` is read as `colours`), and `pick` says whether readers may change it. OJS Manager 1.137 and 1.138 do not know the new names and show their own first look.

The names and the JSON are those of OJS Manager (`ojsmanagerplugin`), where the `…On` switches are for the whole site.

Shared, with nothing to move:

- the settings of *Citation formats* are those of `citationstylelanguageplugin`;
- the highlights are in `publication_settings`, `ojsmHighlights`, one point per line, the same name as in the full manager;
- the DOIs found for references are in `citation_settings`, `crossref::doi`.

Worth copying: `<files_dir>/miniManager/reflinks/c<journal>/removed.json`, the links that somebody removed by hand. `<files_dir>/miniManager/a11y/c<journal>.json` is the last accessibility check. `<files_dir>/miniManager/reports/` holds when the last report left and wishes to delete a record that have not been answered yet. Everything else in `<files_dir>/miniManager/` and the rows `miniRelated` and `miniRelCard` in `submission_settings` are prepared again when needed.

The block in the sidebar is `minikeywordsblock`; that of the full manager is `ojsmkeywordsblock`.

## Side by side

When a page is made, each tool asks whether the full manager runs the same tool in this journal, and then does nothing. The keyword cloud goes on until the block of the full manager has a place in the sidebar. Nothing is written, so the tools are back at once when the full manager is turned off or removed.

From version 1.137.0 on, the full manager answers the question itself with a public method `runsTool(string $tool): bool`, where `$tool` is `related_articles`, `keyword_cloud`, `citation_formats`, `reference_links` or `transparency_card`.

Versions of the full manager up to 1.139 know these five names only. For the tools of 1.1.0 Mini Manager reads the switch of the full manager itself.
