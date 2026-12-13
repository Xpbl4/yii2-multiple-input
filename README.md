# yii2-multiple-input

A Yii2 input widget that edits an array attribute as a list of rows.

The first row of the table is the editor: one input per column and the Add button. A filled editor row is added to the list below; the pencil of a row brings it back to the editor (Update, Cancel), the trash removes it.

## Installation

```bash
composer require xpbl4/yii2-multiple-input
```

## Usage

```php
use xpbl4\multipleinput\MultipleInput;

echo $form->field($model, 'conditions')->widget(MultipleInput::class, [
    'columns' => [
        ['name' => 'field', 'title' => 'Field', 'items' => ['program_id' => 'Program', 'nationality' => 'Nationality'], 'required' => true, 'options' => ['class' => 'col-sm-4']],
        ['name' => 'operator', 'items' => ['in' => 'is', 'not' => 'is not'], 'required' => true],
        // the list follows the chosen field; a field without a list gets a text input
        ['name' => 'value', 'title' => 'Value', 'dependsOn' => 'field', 'items' => ['program_id' => Program::list()], 'multiple' => true, 'required' => true],
    ],
]);
```

The attribute is an array of rows: `[['field' => 'program_id', 'operator' => 'in', 'value' => ['2']], ...]`. Each row is posted as `Model[attribute][n][column]` (an array value as `[column][]`); an empty list posts an empty string, so the attribute is cleared. Validate it in the model (`each`, a filter).

### Columns

| Key | Description |
|---|---|
| `name` | the key of the value in a row (required) |
| `title` | the prompt or placeholder of the editor input |
| `items` | value => label; without items the column is a text input |
| `dependsOn` | the name of another column: `items` is indexed by its value; a value without a list gets a text input |
| `multiple` | a list allows several values; the value is an array |
| `required` | the editor requires a value |
| `options` | HTML attributes of the editor input |
| `headerOptions` | HTML attributes of the editor cell, e.g. `['style' => 'width: 30%']` |

### Widget options

| Option | Default | Description |
|---|---|---|
| `max` | `null` | the most rows; null for any number |
| `select2` | `true` | the lists use Select2 when the page has it (`$.fn.select2`); otherwise plain selects |
| `tableOptions` | `table table-condensed` | HTML attributes of the table |

The message for the row limit goes through `xpbl4Dialog.alert` when the page has it, else `window.alert`.

## Messages

Texts are in the `xpbl4/multipleinput` category. The widget registers it with `@xpbl4/multipleinput/messages` unless the application configures it.
