<?php

// Craft 6: register the legacy class aliases (craft\elements\User, craft\enums\CmsEdition, …)
// that the Yii2 adapter normally registers at runtime, so PHPStan can resolve them.
(new \CraftCms\Yii2Adapter\ClassAliases())->register();
