/**
 * MultipleInput: the editor row adds and updates the rows of a list, see xpbl4\multipleinput\MultipleInput.
 */
(function ($) {
	'use strict';

	function MultipleInput(element, settings) {
		this.$element = $(element);
		this.settings = settings;
		this.$editor = this.$element.find('.multiple-input-editor');
		this.$rows = this.$element.find('.multiple-input-rows');
		this.$save = this.$editor.find('.multiple-input-save');
		this.$cancel = this.$editor.find('.multiple-input-cancel');
		this.next = settings.next || 0;
		this.$editing = null;

		this.initInputs();
		this.bind();
	}

	MultipleInput.prototype = {
		column: function (name) {
			return $.grep(this.settings.columns, function (column) { return column.name === name; })[0];
		},

		cell: function (name) {
			return this.$editor.find('.multiple-input-cell[data-column="' + name + '"]');
		},

		useSelect2: function () {
			return this.settings.select2 && typeof $.fn.select2 === 'function';
		},

		initInputs: function () {
			var self = this;
			if (self.useSelect2()) {
				var $modal = self.$element.closest('.modal');
				self.$editor.find('select').each(function () {
					var $select = $(this);
					$select.select2({
						width: '100%',
						placeholder: $select.data('placeholder') || $select.find('option[value=""]').text() || '',
						allowClear: !$select.prop('multiple') && $select.find('option[value=""]').length > 0,
						dropdownParent: $modal.length ? $modal : $(document.body)
					});
				});
			}
			$.each(self.settings.columns, function (i, column) {
				if (column.dependsOn) self.updateDependent(column);
			});
		},

		bind: function () {
			var self = this;
			$.each(self.settings.columns, function (i, column) {
				if (!column.dependsOn) return;
				self.cell(column.dependsOn).find('[data-name]').on('change.multipleInput', function () {
					self.updateDependent(column);
				});
			});
			self.$save.on('click.multipleInput', function (e) {
				e.preventDefault();
				self.save();
			});
			self.$cancel.on('click.multipleInput', function (e) {
				e.preventDefault();
				self.reset();
			});
			self.$rows.on('click.multipleInput', '.multiple-input-edit', function (e) {
				e.preventDefault();
				self.edit($(this).closest('.multiple-input-row'));
			});
			self.$rows.on('click.multipleInput', '.multiple-input-remove', function (e) {
				e.preventDefault();
				var $row = $(this).closest('.multiple-input-row');
				if ($row.is(self.$editing)) self.reset();
				$row.remove();
				self.$element.trigger('change');
			});
		},

		/**
		 * The list of a dependent column for the value of the other column; a value without a list gets the text input.
		 */
		updateDependent: function (column) {
			var parent = this.inputValue(this.column(column.dependsOn)),
				items = column.items && column.items[parent],
				$cell = this.cell(column.name),
				$select = $cell.find('select'),
				$text = $cell.find('input[type="text"]');

			if (items) {
				var $options = column.multiple ? $() : $('<option>').val('').text($select.find('option[value=""]').text());
				$.each(items, function (i, item) {
					$options = $options.add($('<option>').val(item[0]).text(item[1]));
				});
				$select.empty().append($options).val(column.multiple ? [] : '').trigger('change');
			}
			$select.add($select.next('.select2')).toggle(!!items);
			$text.toggle(!items).val('');
		},

		/**
		 * @returns {boolean} whether the column shows its list (and not the text input)
		 */
		hasList: function (column) {
			if (!column.items) return false;
			if (!column.dependsOn) return true;

			return !!column.items[this.inputValue(this.column(column.dependsOn))];
		},

		inputValue: function (column) {
			var $cell = this.cell(column.name);
			if (this.hasList(column)) {
				var value = $cell.find('select').val();
				return column.multiple ? (value || []) : (value || '');
			}

			return $.trim($cell.find('input[type="text"]').val() || '');
		},

		setInputValue: function (column, value) {
			var $cell = this.cell(column.name);
			if (this.hasList(column)) {
				var $select = $cell.find('select');
				// a list without an empty option goes back to its first item
				if (value === '' && !$select.find('option[value=""]').length) value = $select.find('option:first').val();
				$select.val(value).trigger('change');
			}
			else $cell.find('input[type="text"]').val(value);
		},

		valueLabel: function (column, value) {
			if (!this.hasList(column)) return $.isArray(value) ? value.join(', ') : value;

			var $select = this.cell(column.name).find('select'),
				labels = [];
			$.each($.isArray(value) ? value : [value], function (i, item) {
				var $option = $select.find('option').filter(function () { return this.value === String(item); });
				labels.push($option.length ? $option.text() : item);
			});

			return labels.join(', ');
		},

		validate: function () {
			var self = this, valid = true;
			$.each(self.settings.columns, function (i, column) {
				var $cell = self.cell(column.name),
					value = self.inputValue(column),
					empty = $.isArray(value) ? !value.length : value === '';

				$cell.removeClass('has-error').removeAttr('title');
				if (column.required && empty) {
					$cell.addClass('has-error').attr('title', self.settings.messages.required);
					valid = false;
				}
			});

			return valid;
		},

		save: function () {
			var self = this;
			if (!self.validate()) return;

			if (!self.$editing && self.settings.max && self.$rows.children('.multiple-input-row').length >= self.settings.max) {
				if (window.xpbl4Dialog && xpbl4Dialog.alert) xpbl4Dialog.alert(self.settings.messages.max);
				else window.alert(self.settings.messages.max);
				return;
			}

			var index = self.$editing ? self.$editing.data('index') : self.next++,
				name = self.settings.name + '[' + index + ']',
				row = {},
				$tr = $('<tr class="multiple-input-row">').data('index', index);

			// the labels are read while the editor still shows the values
			$.each(self.settings.columns, function (i, column) {
				var value = self.inputValue(column),
					$td = $('<td>');

				row[column.name] = value;
				$.each($.isArray(value) ? value : [value], function (j, item) {
					$('<input type="hidden">')
						.attr('name', name + '[' + column.name + ']' + ($.isArray(value) ? '[]' : ''))
						.val(item)
						.appendTo($td);
				});
				$td.append(document.createTextNode(self.valueLabel(column, value)));
				$tr.append($td);
			});
			$tr.attr('data-row', JSON.stringify(row)).data('row', row);
			$tr.append($('<td class="text-nowrap">').append(
				$('<div class="btn-group btn-group-xs">').append(
					$('<button type="button" class="btn btn-default multiple-input-edit">').attr('title', self.settings.messages.edit).html('<i class="fa fa-fw fa-pencil"></i>'),
					$('<button type="button" class="btn btn-danger multiple-input-remove">').attr('title', self.settings.messages.delete).html('<i class="fa fa-fw fa-trash"></i>')
				)
			));

			if (self.$editing) self.$editing.replaceWith($tr);
			else self.$rows.append($tr);

			self.reset();
			self.$element.trigger('change');
		},

		edit: function ($row) {
			var self = this,
				row = $row.data('row') || {};

			self.reset();
			// a column is set after the column it depends on, so its list is there
			$.each(self.settings.columns, function (i, column) {
				if (typeof row[column.name] !== 'undefined') self.setInputValue(column, row[column.name]);
			});
			if ($row.data('index') === undefined) $row.data('index', self.next++);
			self.$editing = $row.addClass('info');
			self.$save.removeClass('btn-success').addClass('btn-primary').attr('title', self.settings.messages.update)
				.html('<i class="fa fa-fw fa-check"></i>');
			self.$cancel.show();
		},

		reset: function () {
			var self = this;
			if (self.$editing) self.$editing.removeClass('info');
			self.$editing = null;
			$.each(self.settings.columns, function (i, column) {
				if (column.dependsOn) return;
				self.setInputValue(column, column.multiple ? [] : '');
			});
			self.$editor.find('.multiple-input-cell').removeClass('has-error').removeAttr('title');
			self.$save.removeClass('btn-primary').addClass('btn-success').attr('title', self.settings.messages.add)
				.html('<i class="fa fa-fw fa-plus"></i>');
			self.$cancel.hide();
		}
	};

	$.fn.multipleInput = function (settings) {
		return this.each(function () {
			if (!$.data(this, 'multipleInput')) $.data(this, 'multipleInput', new MultipleInput(this, settings));
		});
	};
})(jQuery);
