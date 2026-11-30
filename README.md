# *How to use this Template Repository*

1. Create the new Repository. EITHER:
   1. Visit https://github.com/acpwebops/acp-drupal-repo-template/ and click the green "Use this template" button in the upper right corner, OR
   2. Visit https://github.com/acpwebops, click the green "New" button at the top of the "Repositories" section, and then select this template under the "Repository template" drop-down on the next page.
2. *This and all following instructions apply to the new repository:* Update the composer.json file's "name" and "homepage" values to ones appropriate for your new module. If your module requires an ACP PHP library (e.g. webapi and abstracts modules each require a corresponding library), add the necessary info to the "repositories" area so composer can find it.
3. The Drupal module name is `meal_planner`, while the repository name is `meal-planner`. __Be sure to use the proper casing for names.__ _(Drupal module names must use `snake_case`, while Github repository names generally use `kebab-case`.)_ This will likely include:
   1. this file
   2. composer.json
   3. meal_planner.install
   4. meal_planner.info.yml
4. Update the README.md (this file) with instructions applicable to your module.
5. Remove this section of the README.md (this file).
6. Commit these changes to the main branch of the new repository.
7. On github:
   1. Add the following Teams to the repo under Collaborators and teams:
      1. ACP Staff (write)
      2. Automated deployment (read)
      3. Drupal module administrators (admin)
   4. Under Branches, create a "classic branch protection rule"
      1. Branch name pattern: main
      2. Tick "Require a pull request before merging"
         1. Tick "Require approvals" if not already ticked
         2. set Required number of approvals before merging to 1.
      2. Tick "Restrict who can push to matching branches"
         1. Tick "Restrict pushes that create matching branches" if not already ticked
         2. Enter "acpwebops/drupal-module-administrators" in the text box
         3. Click "Create" button

# meal-planner
A basic description of the Meal Planner module goes here

### Installation
1. Check out a clean copy of the site you wish to install the module on. I'm using acpservices as an example.
2. Create a branch (e.g. "acpservices-meal-planner") of the site prior to doing anything else on ddev.
3. If you plan to configure the module locally, add a file called "config.local.yaml" to the .ddev folder. It should contain a hostname that matches the production domain name of the site you are installing the on. For example:
```
name: acpservices-meal-planner
additional-fqdns:
  - meal-planner-ddev.acpservices.org
```
4.```ddev start```
3. Add the following to the site's composer.json file manually under requirements:
```
        {
            "type": "vcs",
            "url": "git@github.com:acpwebops/meal-planner.git",
            "no-api": true
        },
[include any other modules required such as data-access]
```
4. ```ddev composer require "acp/meal-planner:^1.0"```
5. Verify that in the web/modules/acp-composer directory you see "meal-planner".
5. Commit, push, merge, and release changes to the site as normal.

### Configuration

Enabling the module installs Recipe and Recipe ingredient content types, along
with Course, Cuisine, Main Ingredient, Recipe Tag, Ingredients, and Ingredient
units vocabularies. Terms can be created as content is edited. Existing
configuration with the same names must be resolved before installing the
module; changing these files later does not update an already installed site.
Uninstalling the module removes its recipe configuration and field data; back up
any recipes and terms before uninstalling.

The fields correspond to the Plan to Eat `recipes.json` export. Title maps to
the node title; directions and description retain multiline text; times are in
minutes. Source created/updated dates are separate from Drupal's own node
timestamps. The export dates do not include a timezone, so the migration uses
UTC unless configured otherwise. Tags are comma-separated and imported as
individual terms.

For each ingredient line, create and publish a Recipe ingredient entry with a
descriptive title, an Ingredients term, a decimal quantity, an Ingredient units
term, and an optional preparation note. Reference those entries in order in the
recipe's Structured ingredients field. Use the same ingredient and unit terms
across recipes; Main Ingredient is only a separate recipe classification. For
example, use the same `flour` and `cup` terms for both 2 cups of flour and 1
cup of flour. A future shopping list can sum quantities by ingredient and unit
for every scheduled recipe occurrence, without combining incompatible units.
Unit conversion, serving scaling, the calendar, and shopping-list generation
are not provided by this module.

Create separate entries for recipe-specific amounts: editing a shared entry
changes every recipe that references it, including earlier recipe revisions.
Entries are independent nodes and must be cleaned up separately if no longer
used. Ensure editors can create and view Recipe ingredient nodes and terms.
Published entries are independently accessible: do not put private information
in their titles or notes without configuring access controls.
The source ingredients field retains a readable representation of the JSON
ingredient objects. The migration creates structured entries directly from
each object's amount, unit, name, and description, normalizing ingredient and
unit terms and converting supported fractions to decimal quantities (up to
four decimal places). Unrecognized amounts are kept in the note rather than
silently treated as zero.

The exported Private value is recorded for reference only: it does not restrict
access to a Drupal node. Configure appropriate access controls before entering
or importing private recipes.

### Importing the JSON export

This version requires a clean reinstall of older module versions, not an
in-place field update. Back up content before uninstalling, since uninstalling
deletes module-owned configuration and field data. Roll back/delete any recipes
created by the title-only `meal_planner_json_test` migration before the full
import to avoid duplicates, then remove that test migration definition.

Use Drupal's Migrate API with the Migrate Plus URL source. The recipe and
ingredient bundles are provided by this module; Migrate Plus provides the JSON
parser and file fetcher, and Migrate Tools provides the commands.

The included `recipes.json` contains 438 recipes. `Title` alone is not unique
(`Ciabatta` and `Mongolian Beef` each occur twice), so the migration uses the
combination of `Title` and `Created At` as its source ID. The JSON selectors
and field mappings are in
`migrations/meal_planner_recipes.yml`.

Install the required contrib modules and enable them:

```sh
ddev composer require drupal/migrate_plus drupal/migrate_tools
ddev drush en meal_planner migrate_plus migrate_tools -y
```

The migration is discovered automatically from the module's `migrations`
directory: **do not run `config:import` or copy it to the site's config sync
directory**. If an earlier setup created a
`migrate_plus.migration.meal_planner_recipes` configuration entity, back up any
custom mappings, delete that entity with the command below, and remove its
copied sync file so it cannot override the plugin definition later:

```sh
ddev drush config:delete migrate_plus.migration.meal_planner_recipes
```

In `migrations/meal_planner_recipes.yml`, set `source.urls` to the JSON file's
path as seen by Drupal. The default `modules/meal-planner/recipes.json` is
relative to the Drupal web root. For a Composer installation at the location
used above, find the absolute container path from the DDEV project root with:

```sh
ddev exec realpath web/modules/acp-composer/meal-planner/recipes.json
```

Set `source_timezone` in both date mappings to the timezone used by the source
export; the template uses UTC as an explicit default because the JSON does not
include a timezone. Keep `item_selector: 0` as an integer to select the recipe
objects in the root JSON array. Rebuild caches after editing the definition,
check that the migration reports 438 source items, and run a small test import:

```sh
ddev drush cr
ddev drush migrate:status meal_planner_recipes
ddev drush migrate:import meal_planner_recipes --limit=5
```

The limited import is a real test, not a dry run. Verify the five recipes and
their fields, then rollback the test and import all rows:

```sh
ddev drush migrate:rollback meal_planner_recipes
ddev drush migrate:import meal_planner_recipes
```

The ingredient process plugin creates ingredient nodes itself, so rollback
does not delete them. The full import reuses test-created components with the
same source IDs and ingredient positions. Delete any unreferenced test
components manually if needed.

Each ingredient object in `Ingredients` becomes a `recipe_ingredient` node.
Its `amount`, `unit`, `name`, and `description` map to quantity, unit term,
ingredient term, and note. The recipe references the created nodes in source
order. The migration creates/reuses ingredient and unit taxonomy terms and
gives each component a stable UUID derived from the source row ID and position.
`Ingredients` is mapped both to `field_recipe_ingredients` (readable source
representation) and `field_recipe_components` (structured references). The
term mappings create/reuse Course, Cuisine, Main Ingredient, and Tag terms in
their configured vocabularies. URLs are converted to link-field values,
`Private` values such as `yes`/`no` to booleans, and dates to UTC datetime
values.

A normal import skips source rows already recorded in the migration map; to
reprocess rows after changing the JSON, run:

```sh
ddev drush migrate:import meal_planner_recipes --update
```

That reruns this transformation, updating components at the same positions.
Components removed from the JSON are not automatically deleted. Amounts that
cannot be converted to decimal quantities are preserved in the component note.

Map recipe values as follows:

| JSON data | Drupal destination |
| --- | --- |
| Recipe name | Recipe node title |
| Course, cuisine, and main ingredient | Recipe taxonomy references; reuse or create terms |
| Tags | Recipe Tag terms, splitting the comma-separated value |
| Description and directions | Description and Directions fields; retain multiline text |
| Preparation, cooking, and total time | Corresponding time fields, in minutes |
| Servings and yield | Servings and yield fields |
| Source, recipe URL, public URL, photo URL, and rating | Corresponding recipe fields when present |
| Created and updated dates | Source date fields; interpret using the export's timezone and convert to UTC |
| Private | Private reference field only; it does not enable access restrictions |
| Ingredient objects | Recipe ingredient nodes, referenced in order from Structured ingredients |

Test the migration on a copy of the site, inspect recipes with complex
ingredients and dates, and only then run it against the destination site.

### How it works

Provide some details of the expected behavior here.

### Issues

Provide a link to the module's issue queue here:
https://github.com/acpwebops/meal-planner/issues


### Troubleshooting

If `config:import` reports missing `system.site` or `core.extension`, or a site
UUID mismatch, the source is not a complete site export. Do not copy those
files or change the site's UUID to make the import pass. This migration is
discovered from the module and does not require configuration synchronization.
Before any future full config import, ensure the sync directory contains the
intended complete export for that site.

If the migration reports zero source items, check `source.urls` inside the
DDEV container, keep the numeric `item_selector: 0`, and rebuild caches.
The correct migration ID is `meal_planner_recipes`, not the title-only test.

### Maintaining the module

It can be challenging to work on a module when it is outside of a working Drupal site. To set up for development of this module within a working drupal site:
1. Determine which site is the best fit, clone the site from github (main branch), and change into that directory.
2. ```ddev start```
3. ```ddev composer require acp/meal-planner --prefer-source``` (this will kick off the rest of the composer install also; you'll also get the git source info for many contrib modules)
4. ```ddev pull [copy of the site]```
5. Using PhpStorm:
   1. Go to Settings -> Version Control -> Directory Mappings
   2. Under "Unregistered Roots", select "web/modules/acp-composer/meal-planner". Click the "+" button.
   3. In the "Project" tool window, you can now right-click the /web/modules/acp-composer/meal-planner directory, select Git, and check out or make a new branch. You can also use the "Git Branch" thingy in the footer.
6. From the Command Line:
   1. Go to web/modules/acp-composer/meal-planner.
   2. ```git checkout main```
   3. You can also check out or create a new branch from main.
