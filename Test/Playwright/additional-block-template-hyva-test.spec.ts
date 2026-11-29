import {test, HYVA_THEME} from './lib/additional-block-template';
import {defineAdditionalBlockTemplateTests} from './lib/additional-block-template-tests';

test.describe('Additional Block Template (Hyva)', function () {
    defineAdditionalBlockTemplateTests(HYVA_THEME);
});
