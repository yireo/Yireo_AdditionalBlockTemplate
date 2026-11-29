import {test, LUMA_THEME} from './lib/additional-block-template';
import {defineAdditionalBlockTemplateTests} from './lib/additional-block-template-tests';

test.describe('Additional Block Template (Luma)', function () {
    defineAdditionalBlockTemplateTests(LUMA_THEME);
});
