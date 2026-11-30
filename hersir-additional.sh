#!/bin/bash
set -e
MODULE_DIR=$(cd "$(dirname "$(readlink -f "$0")")" && pwd)

composer config repositories.yireo-additional-block-template-test-fixture path "$MODULE_DIR/Test/Fixture/AdditionalBlockTemplateTestFixture"
composer show yireo/magento2-additional-block-template-test-fixture >/dev/null 2>&1 \
  || composer require -n -- yireo/magento2-additional-block-template-test-fixture:@dev
bin/magento module:enable Yireo_AdditionalBlockTemplate Yireo_AdditionalBlockTemplateTestFixture
