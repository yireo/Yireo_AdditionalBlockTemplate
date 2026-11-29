case "${GITHUB_JOB:-${CI_JOB_NAME:-}}" in playwright*)
  composer config repositories.local-source path "$PACKAGE_SOURCE"
  composer config repositories.local-source-fixture path "$PACKAGE_SOURCE/Test/Fixture/AdditionalBlockTemplateTestFixture"
  composer require -n -- yireo/magento2-additional-block-template:@dev yireo/magento2-additional-block-template-test-fixture:@dev
  ;;
esac
