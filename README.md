# Playground blueprints

[WordPress Playground](https://wordpress.org/playground/) live demos for awsm plugins. Each plugin has its own folder with a `blueprint.json`.

| Plugin | Live demo |
|---|---|
| [AccessMate](https://wordpress.org/plugins/accessmate/) | [Open demo](https://playground.wordpress.net/?blueprint-url=https://raw.githubusercontent.com/awsmin/playground-blueprints/main/accessmate/blueprint.json) |

Each visitor gets a private, temporary WordPress site in their browser. Nothing is saved after the tab is closed. Setup takes 30–60 seconds.

## Live demo links

```
https://playground.wordpress.net/?blueprint-url=https://raw.githubusercontent.com/awsmin/playground-blueprints/main/<plugin-folder>/blueprint.json
```

The link stays the same when the blueprint changes: edit the file, push to `main`, and the next visitor gets the new version.

## Adding a plugin

1. Create a folder named after the plugin's wordpress.org slug, e.g. `wp-job-openings/`.
2. Add `blueprint.json` to it. Start from `accessmate/blueprint.json`, or see the [blueprint docs](https://wordpress.github.io/wordpress-playground/blueprints).
3. Test it locally:
   ```
   npx @wp-playground/cli@latest server --blueprint=<plugin-folder>/blueprint.json
   ```
4. Add a row to the table above and push.

A check on every push makes sure each blueprint is valid JSON.

## Demo notes

**AccessMate** sets up a fictional coffee shop, Ember & Oak Coffee, on the Ollie theme and opens on the AccessMate dashboard. Home, Menu and Visit Us have deliberate accessibility problems for AccessMate to find; About and Journal are clean for comparison. Photos load from picsum.photos when the demo starts.
