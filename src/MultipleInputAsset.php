<?php

namespace xpbl4\multipleinput;

use yii\web\AssetBundle;

/**
 * The script of [[MultipleInput]].
 */
class MultipleInputAsset extends AssetBundle
{
	/**
	 * {@inheritdoc}
	 */
	public $sourcePath = '@xpbl4/multipleinput/assets';

	/**
	 * {@inheritdoc}
	 */
	public $js = [
		'js/multiple-input.js',
	];

	/**
	 * {@inheritdoc}
	 */
	public $css = [
		'css/multiple-input.css',
	];

	/**
	 * {@inheritdoc}
	 */
	public $depends = [
		'yii\web\JqueryAsset',
		'yii\bootstrap\BootstrapAsset',
	];
}
