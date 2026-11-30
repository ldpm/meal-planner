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

The fields correspond to the Plan to Eat CSV export except for nutrition
columns, which are not stored. Title maps to the node title; original
ingredients, directions and description retain multiline text; times are in
minutes. Source created/updated dates are separate from Drupal's own node
timestamps. The CSV dates do not include a timezone, so an importer must choose
the source timezone and convert them to Drupal's UTC datetime format. CSV tags
must be split on commas into individual terms when importing.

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
Keep the original ingredients field as source text; it is not aggregated. An
importer must parse it into structured entries, normalize ingredient and unit
terms, and convert fractions to decimal quantities (up to four decimal places).
Leave unknown quantities
empty and describe amounts such as "to taste" in the note; they need separate
handling and must not be silently treated as zero. The module does not import
recipes or prepopulate terms.

The exported Private value is recorded for reference only: it does not restrict
access to a Drupal node. Configure appropriate access controls before entering
or importing private recipes.

### Importing a CSV export

Use Drupal's Migrate API with the CSV source plugin and Migrate Plus migration
configuration entities. The recipe and ingredient bundles are provided by this
module; the CSV source and migration commands are provided by contrib modules.
From the Drupal project root, install and enable them:

```sh
ddev composer require drupal/migrate_plus drupal/migrate_tools drupal/migrate_source_csv
ddev drush en meal_planner migrate_plus migrate_tools migrate_source_csv -y
```

Create a copy of the export with a unique, stable `id` column if it does not
already have one. Do not use the recipe title as the ID because titles can
repeat or change. Place the CSV somewhere accessible to the Drupal PHP process
and outside the public web root, then create
`migrate_plus.migration.meal_planner_recipes.yml` in the site's configuration
sync directory. The source column names in this example (`id`, `Name`, and
`Ingredients`) are examples: replace them with the exact, case-sensitive
headers in your export.

```yaml
id: meal_planner_recipes
label: 'Import Meal Planner recipes'
source:
  plugin: csv
  path: /absolute/path/inside-drupal/meal-planner.csv
  header_row_count: 1
  ids:
    - id
  delimiter: ','
  enclosure: '"'
  escape: '\'
process:
  type:
    plugin: default_value
    default_value: recipe
  title: Name
  status:
    plugin: default_value
    default_value: 1
  field_recipe_ingredients: Ingredients
  field_recipe_components:
    - plugin: meal_planner_ingredient_components
      source: Ingredients
  field_recipe_description: Description
  field_recipe_directions: Directions
destination:
  plugin: 'entity:node'
  default_bundle: recipe
```

Add the migration YAML to the sync directory, import the config, inspect the
migration, then run it:

```sh
ddev drush config:import -y
ddev drush migrate:status
ddev drush migrate:import meal_planner_recipes --limit=5
ddev drush migrate:rollback meal_planner_recipes
ddev drush migrate:import meal_planner_recipes
```

The limited import is a real test import, not a dry run. Verify the five recipes
and their ingredients, then rollback that test before importing all rows. The
process plugin creates ingredient nodes itself, so Migrate's rollback removes
the recipe nodes but does not remove those ingredient nodes. The full import
reuses or updates components with the same stable source IDs; inspect and remove
any test-only ingredient nodes that are not referenced after the full import.
Keep the CSV available at the configured path until the migration is complete.

A flat row-to-node import is not sufficient for ingredients: each non-empty
line in the multiline Ingredients value becomes a `recipe_ingredient` node, and
the recipe references those nodes in source order. The plugin creates and reuses
ingredient and unit taxonomy terms, and gives each component a stable UUID
derived from the source row ID and line position. The same source column must
be mapped to both `field_recipe_ingredients` (preserved source text) and
`field_recipe_components` (structured references), as shown above. A normal
import skips source rows already recorded in the migration map; to reprocess
those rows after changing the CSV, run:

```sh
ddev drush migrate:import meal_planner_recipes --update
```

That reruns this transformation, updating components at the same line
positions. Components for lines removed from the CSV are not automatically
deleted.

The CSV parser expects standard quoted CSV records. Multiline ingredient text
must remain inside a quoted CSV cell so embedded line breaks are kept as part
of that recipe's Ingredients value.

The parser recognizes common leading quantities and a built-in set of common
units; unrecognized quantities and units are left unstructured rather than
guessed. It treats text after the first comma, or a trailing "to taste", "as
needed", or "for garnish", as a preparation note. Review ingredient lines and
adjust the parser or correct the source data where needed; it cannot safely
infer every free-form ingredient style. If a source row's ingredient lines are
edited or removed after import, review the existing component nodes as well:
components no longer referenced by the recipe are not automatically deleted.

To map additional recipe fields, add process entries using each exact CSV
header and the Drupal field name, for example `field_recipe_prep_time: Prep
Time` and `field_recipe_servings: Servings`. Reference fields such as Course,
Cuisine, Main Ingredient, and Tags need terms in their respective vocabularies;
map them to term IDs or add a taxonomy-term migration before referencing them.
Interpret Created and Updated dates in the source timezone and convert them to
UTC before mapping. The CSV export itself is not included in this repository,
so verify its headers, delimiter, enclosure, date format, and ingredient
line-break format before importing.

Map recipe values as follows:

| CSV data | Drupal destination |
| --- | --- |
| Recipe name | Recipe node title |
| Course, cuisine, and main ingredient | Recipe taxonomy references; reuse or create terms |
| Tags | Recipe Tag terms, splitting the comma-separated value |
| Description, directions, and original ingredient text | Description, Directions, and Original ingredients fields; retain multiline text |
| Preparation, cooking, and total time | Corresponding time fields, in minutes |
| Servings and yield | Servings and yield fields |
| Source, recipe URL, public URL, photo URL, rating, and cost | Corresponding recipe fields when present |
| Created and updated dates | Source date fields; interpret using the export's timezone and convert to UTC |
| Private | Private reference field only; it does not enable access restrictions |
| Each ingredient line | A Recipe ingredient node, referenced in order from Structured ingredients |

Normalize ingredient and unit terms consistently across recipes. Convert
parseable quantities, including fractions, to decimal values; preserve
preparation details as notes. Leave unknown quantities empty rather than
converting them to zero, and review ambiguous ingredient lines instead of
silently importing an incorrect structured value. Keep the original ingredient
text on the recipe for comparison and recovery.

Do not map nutritional columns: the new content model has no corresponding
fields. Test the migration on a copy of the site, inspect recipes with complex
ingredients and dates, and only then run it against the destination site.

### How it works

Provide some details of the expected behavior here.

### Issues

Provide a link to the module's issue queue here:
https://github.com/acpwebops/meal-planner/issues


### Troubleshooting

Known issues or bugs, common problems that can be corrected through the admin gui, etc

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
