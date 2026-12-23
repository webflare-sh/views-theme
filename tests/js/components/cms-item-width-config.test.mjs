import assert from 'node:assert/strict'
import { test } from 'node:test'
import * as categories from '../../../src/Resources/app/meteor-app/src/cms/categories-overview/types.ts'
import * as features from '../../../src/Resources/app/meteor-app/src/cms/feature-items/types.ts'
import * as groups from '../../../src/Resources/app/meteor-app/src/cms/product-groups-tab/types.ts'

const field = value => ({ source: 'static', value })

for (const { ELEMENT_NAME, getDefaultConfig, normalizeConfig } of [categories, features, groups]) {
    test(`${ELEMENT_NAME} normalizes minimum widths to positive pixel counts or null`, () => {
        assert.deepEqual(getDefaultConfig().elMinWidth, field(null))
        assert.deepEqual(normalizeConfig().elMinWidth, field(null))

        for (const value of [300, '300', '300px', ' 300PX ', '300.5px']) {
            assert.deepEqual(normalizeConfig({ elMinWidth: field(value) }).elMinWidth, field(300))
        }
        const invalid = [null, '', ' ', 0, '0px', -1, '-1px', NaN, Infinity, 'bad', '300px; color:red', true, [300]]
        for (const value of invalid) {
            assert.deepEqual(normalizeConfig({ elMinWidth: field(value) }).elMinWidth, field(null))
        }
    })
}
