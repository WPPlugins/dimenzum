/**
 * Blok „Dimenzum AR“ v editore WordPress (bez zostavovania, len globálne balíky WordPress).
 * Na stránke ho vykreslí PHP (dimenzum_render_block), editor ukazuje náhľad z rovnakého kódu.
 */
(function (wp) {
  var el = wp.element.createElement;
  var __ = wp.i18n.__;
  var bc = wp.blockEditor;
  var c = wp.components;
  var SSR = wp.serverSideRender;
  var useState = wp.element.useState;
  var useEffect = wp.element.useEffect;
  var CUSTOM = '__custom';

  // Zoznam zverejnených projektov zo štúdia (len keď je web prepojený); null kým sa načíta
  function useProjects() {
    var state = useState(null);
    useEffect(function () {
      var live = true;
      wp.apiFetch({ path: '/dimenzum/v1/projects' })
        .then(function (r) { if (live) state[1](r && r.projects ? r.projects : []); })
        .catch(function () { if (live) state[1]([]); });
      return function () { live = false; };
    }, []);
    return state[0];
  }

  // Výber projektu zo zoznamu; bez prepojenia alebo pri cudzom projekte pole na vloženie odkazu
  function Picker(props) {
    var a = props.attributes;
    var set = props.setAttributes;
    var list = props.projects;
    var custom = useState(false);
    var linkField = el(c.TextControl, {
      label: __('Project or experience link', 'dimenzum'),
      help: __('From the Share tab in Dimenzum Studio, e.g. https://ar.example.com/p/glasses-summer', 'dimenzum'),
      value: a.project,
      onChange: function (v) { set({ project: v }); },
    });
    if (list === null) return el(c.Spinner);
    if (!list.length) return linkField;
    var known = list.some(function (p) { return p.slug === a.project; });
    var asLink = custom[0] || (a.project !== '' && !known);
    var options = [{ label: __('No project', 'dimenzum'), value: '' }]
      .concat(list.map(function (p) { return { label: p.name + ' (' + p.slug + ')', value: p.slug }; }))
      .concat([{ label: __('Project or experience link', 'dimenzum'), value: CUSTOM }]);
    return el(
      wp.element.Fragment,
      null,
      el(c.SelectControl, {
        label: __('Dimenzum project', 'dimenzum'),
        value: asLink ? CUSTOM : a.project,
        options: options,
        onChange: function (v) {
          if (v === CUSTOM) { custom[1](true); return; }
          custom[1](false);
          set({ project: v });
        },
      }),
      asLink ? linkField : null,
    );
  }

  wp.blocks.registerBlockType('dimenzum/experience', {
    edit: function (props) {
      var a = props.attributes;
      var set = props.setAttributes;
      var projects = useProjects();
      var picker = el(Picker, { attributes: a, setAttributes: set, projects: projects });
      return el(
        'div',
        bc.useBlockProps(),
        el(
          bc.InspectorControls,
          null,
          el(
            c.PanelBody,
            { title: __('AR experience', 'dimenzum') },
            picker,
            el(c.SelectControl, {
              label: __('Display', 'dimenzum'),
              value: a.mode,
              options: [
                { label: __('Button, opens full screen', 'dimenzum'), value: 'button' },
                { label: __('Inline on the page', 'dimenzum'), value: 'inline' },
              ],
              onChange: function (v) { set({ mode: v }); },
            }),
            a.mode === 'inline'
              ? el(c.RangeControl, { label: __('Height (px)', 'dimenzum'), min: 300, max: 1200, step: 10, value: a.height, onChange: function (v) { set({ height: v || 600 }); } })
              : el(c.TextControl, { label: __('Button text', 'dimenzum'), value: a.label, maxLength: 60, onChange: function (v) { set({ label: v }); } }),
          ),
        ),
        a.project
          ? el(SSR, { block: 'dimenzum/experience', attributes: a })
          : el(c.Placeholder, { icon: 'visibility', label: 'Dimenzum AR', instructions: projects && projects.length ? undefined : __('Paste the experience link from Dimenzum Studio in the block settings.', 'dimenzum') }, projects && projects.length ? picker : null),
      );
    },
    save: function () {
      return null;
    },
  });
})(window.wp);
