/* Divi 5 Modul "Messe-Liste": Editor-Teil (ohne Build, nutzt die globalen Divi-Pakete) */
(function () {
	'use strict';
	var V = window.vendor || {}, D = window.divi || {};
	var React = V.React || window.React, h = React.createElement;
	var hooks = (V.wp && V.wp.hooks) || (window.wp && window.wp.hooks);
	var M = D.module, ML = D.moduleLibrary, MU = D.moduleUtils, REST = D.rest;
	if (!React || !hooks || !M || !ML || !REST) { return; }

	var META = /*META*/null;

	function Styles(p) {
		var dec = p.defaultPrintedStyleAttrs && p.defaultPrintedStyleAttrs.module && p.defaultPrintedStyleAttrs.module.decoration;
		return h(M.StyleContainer, { mode: p.mode, state: p.state, noStyleTag: p.noStyleTag },
			p.elements.style({ attrName: 'module', styleProps: { defaultPrintedStyleAttrs: dec, disabledOn: { disabledModuleVisibility: p.settings && p.settings.disabledModuleVisibility } } }));
	}
	function ScriptData(p) { return h(React.Fragment, null, p.elements.scriptData({ attrName: 'module' })); }
	function Classnames() { /* keine eigenen Klassen */ }

	function Edit(props) {
		var attrs = props.attrs || {};
		var o = (((attrs.liste || {}).innerContent || {}).desktop || {}).value || {};
		var f = REST.useFetch({ html: '' });
		var abort = React.useRef();
		var q = ['typ', 'kind', 'columns', 'year', 'layout', 'leer'].map(function (k) { return k + '=' + encodeURIComponent(o[k] == null ? '' : o[k]); }).join('&');

		React.useEffect(function () {
			if (abort.current) { abort.current.abort(); }
			abort.current = new AbortController();
			f.fetch({ restRoute: '/mgd/v1/messe-liste?' + q, method: 'GET', signal: abort.current.signal }).catch(function (e) { if (window.console) { console.error(e); } });
			return function () { if (abort.current) { abort.current.abort(); } };
		}, [q]);

		var inhalt = f.isLoading ? 'Liste wird geladen …' : ((f.response && f.response.html) || 'Keine Einträge in dieser Liste.');
		return h(M.ModuleContainer, {
			attrs: attrs, elements: props.elements, id: props.id, name: props.name,
			stylesComponent: Styles, classnamesFunction: Classnames, scriptDataComponent: ScriptData,
			isLooped: props.isLooped, loopIndex: props.loopIndex
		},
			props.elements.styleComponents({ attrName: 'module' }),
			h(M.ElementComponents, { attrs: (attrs.module && attrs.module.decoration) || {}, id: props.id }),
			h('div', { className: 'mgd_messe_liste__inner', style: o.fontSize ? { fontSize: o.fontSize } : undefined, dangerouslySetInnerHTML: { __html: inhalt } })
		);
	}

	hooks.addAction('divi.moduleLibrary.registerModuleLibraryStore.after', 'mgdMesseListe', function () {
		ML.registerModule(META, { placeholderContent: {}, renderers: { edit: Edit }, callbacks: { content: { elements: MU && MU.elementsCallbacks } } });
	});
})();
