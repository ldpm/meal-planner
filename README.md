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

Enabling the module installs a Recipe content type and Course, Cuisine, Main
Ingredient, and Recipe Tag vocabularies. Terms can be created as recipes are
edited. Existing configuration with the same names must be resolved before
installing the module; changing these files later does not update an already
installed site.
Uninstalling the module removes its recipe configuration and field data; back up
any recipes and terms before uninstalling.

The fields correspond to the Plan to Eat CSV export. Title maps to the node
title; ingredients, directions and description retain multiline text; times are
in minutes; and nutrition values retain their original units as text. Source
created/updated dates are separate from Drupal's own node timestamps. The CSV
dates do not include a timezone, so an importer must choose the source timezone
and convert them to Drupal's UTC datetime format. CSV tags must be split on
commas into individual terms when importing. The module
provides the content model, not an importer or prepopulated recipe data.

The exported Private value is recorded for reference only: it does not restrict
access to a Drupal node. Configure appropriate access controls before entering
or importing private recipes.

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
