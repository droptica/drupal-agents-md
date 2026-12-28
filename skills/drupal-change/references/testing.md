# Which test, and how to run it

Test behaviour that a user or another module can see. A test that breaks when you rename a private method tests the wrong thing.

| What you changed | Type | Base class |
|---|---|---|
| Pure logic: parsing, calculation, mapping | Unit | `UnitTestCase` |
| Service, hook, plugin, entity, query, access result, update of data | Kernel | `KernelTestBase` |
| Route access, forms, page cache, output of a full page | Functional | `BrowserTestBase` |
| JavaScript behaviour, AJAX, dialogs | FunctionalJavascript | `WebDriverTestBase` |
| A flow that depends on this site's config and content | The end-to-end tool the project has | |

Start with Kernel. It runs real Drupal services without a browser. Mocking half of the entity API in a unit test proves little.

## Run

Use the project's own command first: `composer.json` scripts, `.ddev/commands`, the CI file. When there is none, this works on DDEV:

```bash
ddev exec 'mkdir -p web/sites/simpletest && cd web && \
  SIMPLETEST_BASE_URL=http://localhost SIMPLETEST_DB=mysql://db:db@db/db \
  ../vendor/bin/phpunit -c core/phpunit.xml.dist modules/custom/NAME'
```

- PHPUnit comes from `drupal/core-dev`. Adding it is a Composer change, so ask first.
- Tables of a test get a prefix, so the tests do not change the site's own data.
- FunctionalJavascript needs a browser container, for example the DDEV add-on `ddev/ddev-selenium-standalone-chrome`.
- Drupal 12 packages have no `core/tests`. The error is `Cannot open bootstrap script`. Install core from source where tests run:

  ```bash
  ddev composer config preferred-install.drupal/core source
  ddev composer reinstall drupal/core
  ```

## Write

- Kernel, Functional and FunctionalJavascript classes need `#[RunTestsInSeparateProcesses]`. Drupal 12 throws an exception without it.
- PHPUnit 12, used by Drupal 12, ignores `@group` and `@dataProvider`. Use `#[Group]` and `#[DataProvider]`.
- List every module the test needs in `$modules`. Install entity schemas with `installEntitySchema()`.
- Take the expected value from the requirement. An expected value that the test computes the same way as the code proves nothing.
- Run the test before the fix and read why it fails. A failure in the setup is not the failure you want.
