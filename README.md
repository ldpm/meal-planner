# *How to use this Template Repository*

1. Create the new Repository. EITHER:
   1. Visit https://github.com/acpwebops/acp-drupal-repo-template/ and click the green "Use this template" button in the upper right corner, OR
   2. Visit https://github.com/acpwebops, click the green "New" button at the top of the "Repositories" section, and then select this template under the "Repository template" drop-down on the next page.
2. *This and all following instructions apply to the new repository:* Update the composer.json file's "name" and "homepage" values to ones appropriate for your new module. If your module requires an ACP PHP library (e.g. webapi and abstracts modules each require a corresponding library), add the necessary info to the "repositories" area so composer can find it.
3. Find all references to `module_name` & `module-name` in this directory and update them accordingly. __Be sure to use the proper casing for names.__ _(Drupal module names must use `snake_case`, while Github repository names generally use `kebab-case`.)_ This will likely include:
   1. this file
   2. composer.json
   3. module_name.install
   4. module_name.info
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

# acp-drupal-your-module
A basic decription of your module goes here

### Installation
1. Check out a clean copy of the site you wish to install the module on. I'm using acpservices as an example.
2. Create a branch (e.g. "acpservices-your-module") of the site prior to doing anything else on ddev.
3. If you plan to configure the module locally, add a file called "config.local.yaml" to the .ddev folder. It should contain a hostname that matches the production domain name of the site you are installing the on. For example:
```
name: acpservices-your-module
additional-fqdns:
  - your-module-ddev.acpservices.org
```
4.```ddev start```
3. Add the following to the site's composer.json file manually under requirements:
```
        {
            "type": "vcs",
            "url": "git@github.com:acpwebops/acp-drupal-your-module.git",
            "no-api": true
        },
[include any other modules required such as data-access]
```
4. ```ddev composer require "acp/your-module:^1.0"```
5. Verify that in the web/modules/acp-composer directory you see "your-module".
5. Commit, push, merge, and release changes to the site as normal.

### Configuration

Include instructions how to configure the module per-site here.

### How it works

Provide some details of the expected behavior here.

### Issues

Provide a link to the module's issue queue here:
https://github.com/acpwebops/acp-drupal-your-module/issues


### Troubleshooting

Known issues or bugs, common problems that can be corrected through the admin gui, etc

### Maintaining the module

It can be challenging to work on a module when it is outside of a working Drupal site. To set up for development of this module within a working drupal site:
1. Determine which site is the best fit, clone the site from github (main branch), and change into that directory.
2. ```ddev start```
3. ```ddev composer require acp/your-module --prefer-source``` (this will kick off the rest of the composer install also; you'll also get the git source info for many contrib modules)
4. ```ddev pull [copy of the site]```
5. Using PhpStorm:
   1. Go to Settings -> Version Control -> Directory Mappings
   2. Under "Unregistered Roots", select "web/modules/acp-composer/your-module". Click the "+" button.
   3. In the "Project" tool window, you can now right-click the /web/modules/acp-composer/your-module directory, select Git, and check out or make a new branch. You can also use the "Git Branch" thingy in the footer.
6. From the Command Line:
   1. Go to web/modules/acp-composer/your-module.
   2. ```git checkout main```
   3. You can also check out or create a new branch from main.
