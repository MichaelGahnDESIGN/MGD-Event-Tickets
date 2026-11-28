/* Divi 5 Modul "Messe-Liste": Editor-Teil (ohne Build, nutzt die globalen Divi-Pakete) */
(function () {
	'use strict';
	var V = window.vendor || {}, D = window.divi || {};
	var React = V.React || window.React, h = React.createElement;
	var hooks = (V.wp && V.wp.hooks) || (window.wp && window.wp.hooks);
	var M = D.module, ML = D.moduleLibrary, MU = D.moduleUtils, REST = D.rest;
	if (!React || !hooks || !M || !ML || !REST) { return; }

	var META = {"name": "mgd/messe-liste", "d4Shortcode": "", "title": "Messe-Liste", "titles": "Messe-Listen", "moduleIcon": "divi/blurb", "moduleClassName": "mgd_messe_liste", "moduleOrderClassName": "mgd_messe_liste", "category": "module", "childrenName": [], "attributes": {"module": {"type": "object", "selector": "{{selector}}", "default": {"meta": {"adminLabel": {"desktop": {"value": "Messe-Liste"}}}}, "settings": {"meta": {"adminLabel": {}}, "advanced": {"htmlAttributes": {}}, "decoration": {"background": {}, "sizing": {}, "spacing": {}, "border": {}, "boxShadow": {}, "filters": {}, "transform": {}, "animation": {}, "overflow": {}, "disabledOn": {}, "transition": {}, "position": {}, "zIndex": {}, "scroll": {}, "sticky": {}}}}, "liste": {"type": "object", "selector": "{{selector}} .mgd_messe_liste__inner", "default": {"innerContent": {"desktop": {"value": {"typ": "partner", "kind": "exhibitor", "columns": "6", "year": "", "layout": "tabs", "leer": "", "fontSize": ""}}}}, "settings": {"innerContent": {"groupType": "group-items", "items": {"typ": {"groupSlug": "contentListe", "priority": 10, "render": true, "subName": "typ", "label": "Liste", "description": "Welche Liste soll angezeigt werden? Die Inhalte kommen aus dem Messe-Plugin (Partner, Profile, Programm).", "features": {"sticky": false, "responsive": false, "hover": false, "dynamicContent": false}, "component": {"name": "divi/select", "type": "field", "props": {"options": {"partner": {"label": "Logo-Raster (Aussteller, Sponsoren, Medienpartner)"}, "speaker": {"label": "Speaker-Liste"}, "programm": {"label": "Programm (Stages)"}, "agenda": {"label": "Eigene Agenda"}}}}}, "kind": {"groupSlug": "contentListe", "priority": 20, "render": true, "subName": "kind", "label": "Art (nur Logo-Raster)", "description": "Welche Art soll das Logo-Raster zeigen?", "features": {"sticky": false, "responsive": false, "hover": false, "dynamicContent": false}, "component": {"name": "divi/select", "type": "field", "props": {"options": {"exhibitor": {"label": "Aussteller"}, "sponsor": {"label": "Sponsor"}, "media": {"label": "Medienpartner"}, "powered": {"label": "Powered by (Hauptsponsor)"}, "afterwork": {"label": "After-Work-Event-Partner"}}}}}, "columns": {"groupSlug": "contentListe", "priority": 30, "render": true, "subName": "columns", "label": "Spalten (nur Logo-Raster)", "description": "Anzahl der Spalten, 1 bis 6.", "features": {"sticky": false, "responsive": false, "hover": false, "dynamicContent": false}, "component": {"name": "divi/text", "type": "field"}}, "year": {"groupSlug": "contentListe", "priority": 40, "render": true, "subName": "year", "label": "Jahr (nur Logo-Raster)", "description": "Nur Einträge dieses Jahres zeigen. Leer = alle Jahre.", "features": {"sticky": false, "responsive": false, "hover": false, "dynamicContent": false}, "component": {"name": "divi/text", "type": "field"}}, "layout": {"groupSlug": "contentListe", "priority": 50, "render": true, "subName": "layout", "label": "Darstellung (nur Programm)", "description": "Programm als Tabs oder als Liste.", "features": {"sticky": false, "responsive": false, "hover": false, "dynamicContent": false}, "component": {"name": "divi/select", "type": "field", "props": {"options": {"tabs": {"label": "Tabs"}, "list": {"label": "Liste"}}}}}, "leer": {"groupSlug": "contentListe", "priority": 60, "render": true, "subName": "leer", "label": "Text, wenn die Liste leer ist (nur Speaker)", "description": "Wird gezeigt, solange noch keine Speaker veröffentlicht sind.", "features": {"sticky": false, "responsive": false, "hover": false, "dynamicContent": false}, "component": {"name": "divi/text", "type": "field"}}, "fontSize": {"groupSlug": "contentListe", "priority": 60, "render": true, "subName": "fontSize", "label": "Schriftgröße der Liste (optional)", "description": "Zum Beispiel 17px. Leer lassen = Standard der Seite.", "features": {"sticky": false, "responsive": false, "hover": false, "dynamicContent": false}, "component": {"name": "divi/text", "type": "field"}}}}}}}, "customCssFields": {}, "settings": {"content": "auto", "design": "auto", "advanced": "auto", "groups": {"contentListe": {"panel": "content", "priority": 10, "groupName": "contentListe", "multiElements": true, "component": {"name": "divi/composite", "props": {"groupLabel": "Liste"}}}}}};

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
