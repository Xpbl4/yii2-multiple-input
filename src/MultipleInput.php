<?php

namespace xpbl4\multipleinput;

use Yii;
use yii\base\InvalidConfigException;
use yii\bootstrap\ButtonGroup;
use yii\helpers\ArrayHelper;
use yii\helpers\Html;
use yii\helpers\Json;
use yii\widgets\InputWidget;

/**
 * MultipleInput edits an array attribute as a list of rows.
 *
 * The first row of the table is the editor: one input per column and the Add button. A filled editor row
 * is added to the list below it; the pencil of a row brings it back to the editor, the trash removes it.
 * Each row is posted as `Model[attribute][n][column]` (an array value as `[column][]`); an empty list
 * posts an empty string, so the attribute is cleared.
 *
 * ```php
 * echo $form->field($model, 'conditions')->widget(MultipleInput::class, [
 *     'columns' => [
 *         ['name' => 'field', 'title' => 'Field', 'items' => ['program_id' => 'Program', 'nationality' => 'Nationality'], 'required' => true],
 *         ['name' => 'operator', 'items' => ['in' => 'is', 'not' => 'is not'], 'required' => true],
 *         // a list for the chosen field; a field without a list gets a text input
 *         ['name' => 'value', 'title' => 'Value', 'dependsOn' => 'field', 'items' => ['program_id' => Program::list()], 'multiple' => true, 'required' => true],
 *     ],
 * ]);
 * ```
 */
class MultipleInput extends InputWidget
{
	/**
	 * @var array the columns of a row. Each column is an array:
	 * - name: string, the key of the value in a row;
	 * - title: string, the prompt (placeholder) of the editor input; a single list without a title starts at its first item;
	 * - items: array, value => label; without items the column is a text input;
	 * - dependsOn: string, the name of another column: then `items` is indexed by the value of that column,
	 *   and a value without a list gets a text input;
	 * - multiple: bool, whether a list allows several values (the value is an array);
	 * - required: bool, whether the editor requires a value;
	 * - options: array, HTML attributes of the editor input;
	 * - headerOptions: array, HTML attributes of the editor cell (a `style` with its width, for example).
	 */
	public $columns = [];

	/**
	 * @var int|null the most rows the list takes; null for any number
	 */
	public $max;

	/**
	 * @var bool whether the lists of the editor use Select2 when the page has it (`$.fn.select2`)
	 */
	public $select2 = true;

	/**
	 * @var array HTML attributes of the table
	 */
	public $tableOptions = ['class' => 'table table-condensed multiple-input-table'];

	/**
	 * {@inheritdoc}
	 */
	public function init()
	{
		parent::init();
		static::registerTranslations();

		if (empty($this->columns)) throw new InvalidConfigException(get_class($this).'::$columns must be set.');
		foreach ($this->columns as $i => $column) {
			if (empty($column['name'])) throw new InvalidConfigException(get_class($this).'::$columns['.$i.'] must have a name.');
		}
	}

	/**
	 * Registers the `xpbl4/multipleinput` message category unless the application has configured it.
	 */
	public static function registerTranslations()
	{
		$i18n = Yii::$app->getI18n();
		if (!isset($i18n->translations['xpbl4/multipleinput'])) {
			$i18n->translations['xpbl4/multipleinput'] = [
				'class' => \yii\i18n\PhpMessageSource::class,
				'sourceLanguage' => 'en-US',
				'basePath' => '@xpbl4/multipleinput/messages',
			];
		}
	}

	/**
	 * {@inheritdoc}
	 */
	public function run()
	{
		$name = $this->hasModel() ? Html::getInputName($this->model, $this->attribute) : $this->name;
		$rows = $this->hasModel() ? Html::getAttributeValue($this->model, $this->attribute) : $this->value;
		$rows = is_array($rows) ? array_values($rows) : [];

		$editor = '';
		foreach ($this->columns as $column) {
			$headerOptions = ArrayHelper::getValue($column, 'headerOptions', []);
			Html::addCssClass($headerOptions, 'multiple-input-cell');
			$headerOptions['data-column'] = $column['name'];
			$editor .= Html::tag('th', $this->renderEditorInput($column), $headerOptions);
		}
		$editor .= Html::tag('th', $this->renderEditorButtons(), ['class' => 'multiple-input-actions text-nowrap']);

		$body = '';
		foreach ($rows as $index => $row) {
			$body .= $this->renderRow($name, $index, (array)$row);
		}

		$options = $this->options;
		// ActiveField::widget() gives an input widget the class of an input; the inputs are in the editor row
		Html::removeCssClass($options, 'form-control');
		Html::addCssClass($options, 'multiple-input');
		$content = Html::beginTag('div', $options);
		// an empty list still posts the attribute, so it is cleared
		$content .= Html::hiddenInput($name, '');
		$content .= Html::beginTag('table', $this->tableOptions);
		$content .= Html::tag('thead', Html::tag('tr', $editor, ['class' => 'multiple-input-editor']));
		$content .= Html::tag('tbody', $body, ['class' => 'multiple-input-rows']);
		$content .= Html::endTag('table');
		$content .= Html::endTag('div');

		$this->registerClientScript($name, count($rows));

		return $content;
	}

	/**
	 * @param array $column
	 * @return string the input of the column in the editor row
	 */
	protected function renderEditorInput($column)
	{
		$options = ArrayHelper::getValue($column, 'options', []);
		Html::addCssClass($options, 'form-control input-sm');
		$options['data-name'] = $column['name'];
		$title = ArrayHelper::getValue($column, 'title');

		$hasItems = isset($column['items']);
		$input = '';
		if ($hasItems) {
			$selectOptions = $options;
			$selectOptions['multiple'] = !empty($column['multiple']);
			if ($selectOptions['multiple']) $selectOptions['data-placeholder'] = $title;
			// a list without a title has no empty option: its first item is chosen
			elseif ($title !== null) $selectOptions['prompt'] = (string)$title;
			// a dependent list gets its items from the value of the other column
			$items = empty($column['dependsOn']) ? $column['items'] : [];
			$input .= Html::dropDownList(null, null, $items, $selectOptions);
		}
		if (!$hasItems || !empty($column['dependsOn'])) {
			$textOptions = $options;
			$textOptions['placeholder'] = $title;
			// a dependent column shows the text input while the other column has no list for its value
			if (!empty($column['dependsOn'])) Html::addCssStyle($textOptions, 'display: none;');
			$input .= Html::textInput(null, null, $textOptions);
		}

		return $input;
	}

	/**
	 * @return string the Add (or Update, while a row is edited) and Cancel buttons of the editor row
	 */
	protected function renderEditorButtons()
	{
		return ButtonGroup::widget([
			'encodeLabels' => false,
			'options' => ['class' => 'btn-group-sm'],
			'buttons' => [
				['label' => '<i class="fa fa-fw fa-plus"></i>', 'options' => ['type' => 'button', 'class' => 'btn btn-success multiple-input-save', 'title' => Yii::t('xpbl4/multipleinput', 'Add')]],
				['label' => '<i class="fa fa-fw fa-times"></i>', 'options' => ['type' => 'button', 'class' => 'btn btn-default multiple-input-cancel', 'title' => Yii::t('xpbl4/multipleinput', 'Cancel'), 'style' => 'display: none;']],
			],
		]);
	}

	/**
	 * @param string $name the input name of the attribute
	 * @param int $index
	 * @param array $row
	 * @return string a row of the list: the label and the hidden inputs of each column, and its buttons
	 */
	protected function renderRow($name, $index, $row)
	{
		$cells = '';
		foreach ($this->columns as $column) {
			$value = ArrayHelper::getValue($row, $column['name']);
			$inputs = '';
			if (is_array($value)) {
				foreach ($value as $item) $inputs .= Html::hiddenInput($name.'['.$index.']['.$column['name'].'][]', $item);
			} else {
				$inputs .= Html::hiddenInput($name.'['.$index.']['.$column['name'].']', $value);
			}
			$cells .= Html::tag('td', $inputs.Html::encode($this->valueLabel($column, $value, $row)));
		}
		$cells .= Html::tag('td', ButtonGroup::widget([
			'encodeLabels' => false,
			'options' => ['class' => 'btn-group-xs'],
			'buttons' => [
				['label' => '<i class="fa fa-fw fa-pencil"></i>', 'options' => ['type' => 'button', 'class' => 'btn btn-default multiple-input-edit', 'title' => Yii::t('xpbl4/multipleinput', 'Edit')]],
				['label' => '<i class="fa fa-fw fa-trash"></i>', 'options' => ['type' => 'button', 'class' => 'btn btn-danger multiple-input-remove', 'title' => Yii::t('xpbl4/multipleinput', 'Delete')]],
			],
		]), ['class' => 'text-nowrap']);

		return Html::tag('tr', $cells, ['class' => 'multiple-input-row', 'data-row' => Json::encode($row)]);
	}

	/**
	 * @param array $column
	 * @param mixed $value
	 * @param array $row
	 * @return string the text of a value: the labels of its list items, or the value itself
	 */
	protected function valueLabel($column, $value, $row)
	{
		$items = $this->columnItems($column, $row);
		if ($items === null) return is_array($value) ? implode(', ', $value) : (string)$value;

		$labels = [];
		foreach ((array)$value as $item) $labels[] = isset($items[$item]) ? $items[$item] : $item;

		return implode(', ', $labels);
	}

	/**
	 * @param array $column
	 * @param array $row
	 * @return array|null the list of the column for the row, null for a text value
	 */
	protected function columnItems($column, $row)
	{
		if (!isset($column['items'])) return null;
		if (empty($column['dependsOn'])) return $column['items'];

		$parent = ArrayHelper::getValue($row, $column['dependsOn']);
		return isset($column['items'][$parent]) ? $column['items'][$parent] : null;
	}

	/**
	 * @param string $name the input name of the attribute
	 * @param int $count the number of rows
	 */
	protected function registerClientScript($name, $count)
	{
		$view = $this->getView();
		MultipleInputAsset::register($view);

		$columns = [];
		foreach ($this->columns as $column) {
			$columns[] = [
				'name' => $column['name'],
				'items' => isset($column['items']) ? $this->clientItems($column) : null,
				'dependsOn' => ArrayHelper::getValue($column, 'dependsOn'),
				'multiple' => !empty($column['multiple']),
				'required' => !empty($column['required']),
			];
		}
		$settings = [
			'name' => $name,
			'columns' => $columns,
			'max' => $this->max,
			'next' => $count,
			'select2' => $this->select2,
			'messages' => [
				'required' => Yii::t('xpbl4/multipleinput', 'This field cannot be blank.'),
				'max' => Yii::t('xpbl4/multipleinput', 'The list takes at most {n, plural, one{# row} other{# rows}}.', ['n' => (int)$this->max]),
				'add' => Yii::t('xpbl4/multipleinput', 'Add'),
				'update' => Yii::t('xpbl4/multipleinput', 'Update'),
				'edit' => Yii::t('xpbl4/multipleinput', 'Edit'),
				'delete' => Yii::t('xpbl4/multipleinput', 'Delete'),
			],
		];
		$view->registerJs('jQuery('.Json::htmlEncode('#'.$this->options['id']).').multipleInput('.Json::htmlEncode($settings).');');
	}

	/**
	 * @param array $column
	 * @return array the items for the client: a list of [value, label] pairs keeps the order of the items
	 * (a JavaScript object would sort numeric keys); for a dependent column, such a list per value
	 */
	protected function clientItems($column)
	{
		$pairs = function ($items) {
			$result = [];
			foreach ($items as $value => $label) $result[] = [(string)$value, (string)$label];
			return $result;
		};
		if (empty($column['dependsOn'])) return $pairs($column['items']);

		$result = [];
		foreach ($column['items'] as $parent => $items) $result[(string)$parent] = $pairs($items);

		return $result;
	}
}
