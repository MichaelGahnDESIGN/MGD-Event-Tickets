/* Editor Knopf </>: HTML Code ansehen und bei Bedarf bearbeiten (Fenster) */
tinymce.PluginManager.add('mchtml', function (editor) {
	editor.addButton('mchtml', {
		text: '</>',
		tooltip: 'HTML-Code ansehen und bearbeiten',
		onclick: function () {
			editor.windowManager.open({
				title: 'HTML-Code (nur ändern, wenn du dich auskennst)',
				body: [{ type: 'textbox', name: 'code', multiline: true, minWidth: 680, minHeight: 380, spellcheck: false, classes: 'mc-html-code', value: editor.getContent({ source_view: true }) }],
				onsubmit: function (e) {
					editor.focus();
					editor.undoManager.transact(function () { editor.setContent(e.data.code); }); // wie getippt, Zurück geht weiter
					editor.fire('change');
					editor.nodeChanged();
				}
			});
		}
	});
});
