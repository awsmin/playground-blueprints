# Playground blueprints

[WordPress Playground](https://wordpress.org/playground/) live demos for awsm plugins. Each plugin has its own folder with a `blueprint.json`.

| Plugin | Live demo |
|---|---|
| [AccessMate](https://wordpress.org/plugins/accessmate/) | [Open demo](https://playground.wordpress.net/?blueprint-url=https://raw.githubusercontent.com/awsmin/playground-blueprints/main/accessmate/blueprint.json) |
| [HireZoot](https://wordpress.org/plugins/wp-job-openings/) | [Open demo](https://playground.wordpress.net/?blueprint-url=https://raw.githubusercontent.com/awsmin/playground-blueprints/main/hirezoot/blueprint.json) |

Each visitor gets a private, temporary WordPress site in their browser. Nothing is saved after the tab is closed. Setup takes 30–60 seconds.

## Live demo links

```
https://playground.wordpress.net/?blueprint-url=https://raw.githubusercontent.com/awsmin/playground-blueprints/main/<plugin-folder>/blueprint.json
```

The link stays the same when the blueprint changes: edit the file, push to `main`, and the next visitor gets the new version.

## Adding a plugin

1. Create a folder named after the plugin, in lowercase with hyphens, e.g. `hirezoot/`. The folder name is part of the demo link, so don't rename it once the link is in use.
2. Add `blueprint.json` to it. Start from an existing one, or see the [blueprint docs](https://wordpress.github.io/wordpress-playground/blueprints). For more than a few lines of setup, put the PHP in a `setup.php` next to it, as `hirezoot/` does: the blueprint downloads it from this repo and runs it.
3. Test it locally:
   ```
   npx @wp-playground/cli@latest server --blueprint=<plugin-folder>/blueprint.json
   ```
4. Add a row to the table above and push.

A check on every push makes sure each blueprint is valid JSON.

## Demo notes

**AccessMate** sets up a fictional coffee shop, Ember & Oak Coffee, on the Ollie theme. It opens on the home page with the AccessMate scan panel open (`/?accessmate_scan=1`), and the visitor accessibility widget is switched on, bottom-left. The content lives in `accessmate/setup.php`. Home, Menu and Visit Us have deliberate accessibility problems for AccessMate to find; About and Journal are clean for comparison. Photos load from picsum.photos when the demo starts.

**HireZoot** sets up a careers site for a fictional product studio, Brightline Studio, on the Ollie theme and opens on the home page, which shows the jobs as a grid; the HireZoot screens are in the dashboard. It has 10 jobs across 5 teams and 15 applications with PDF résumés; visitors can also apply themselves. A Layouts menu shows the HireZoot block in five setups: list, grid, grid with sidebar filters, list with sidebar and pagination, and a compact grid. The content lives in `hirezoot/setup.php`. Photos load from picsum.photos when the demo starts.
