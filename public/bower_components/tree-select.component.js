/**
 * <tree-select> — liste déroulante en arbre pour AngularJS 1.5+ (compatible Angular Material).
 *
 * - Seules les FEUILLES sont sélectionnables ; les parents se déplient / se replient.
 * - Aucune dépendance à md-select ni à un fichier CSS externe : le style est injecté par le composant.
 * - Validation : attribut `required` (ou `ng-required`) natif ; erreur dans form.<name>.$error.required.
 *
 * Utilisation :
 *   angular.module('monApp', ['treeSelect']);
 *
 *   <tree-select name="salle"
 *                ng-model="$ctrl.classroom"   // id de la feuille, ou la feuille entière avec value-as="object"
 *                data="$ctrl.classrooms"      // [{id,name,children,isLeaf,level}], [[...]] accepté
 *                value-as="object"            // optionnel : ng-model reçoit l'objet (avec .id) au lieu de l'id
 *                label="Salle"
 *                placeholder="Sélectionner une salle…"
 *                required
 *                on-change="$ctrl.onPick(leaf, path)">
 *   </tree-select>
 *
 * Options : disabled, expand-all (défaut true), indent (px, défaut 18), separator (défaut " / ").
 *
 * ATTENTION : ne chargez pas ce fichier ET une autre copie du composant (par ex. celle ajoutée à la fin
 * du module 'teachingunit') : <tree-select> serait déclaré deux fois (erreur « Multiple directives »).
 */
(function () {
  'use strict';

  var CSS = [
    '.ts{position:relative;font-family:Roboto,"Helvetica Neue",Arial,sans-serif;font-size:15px;margin:8px 0 16px;color:rgba(0,0,0,.87)}',
    '.ts-label{display:block;font-size:12px;color:rgba(0,0,0,.6);margin-bottom:4px}',
    '.ts-btn{width:100%;display:flex;align-items:center;justify-content:space-between;gap:8px;text-align:left;font:inherit;color:inherit;',
    'background:#fff;border:1px solid rgba(0,0,0,.3);border-radius:4px;padding:9px 12px;cursor:pointer;min-height:40px}',
    '.ts-btn:focus{outline:none;border-color:#3f51b5;box-shadow:0 0 0 1px #3f51b5}',
    '.ts-btn[disabled]{opacity:.5;cursor:not-allowed}',
    '.ts-invalid .ts-btn{border-color:#dd2c00}',
    '.ts-ph{color:rgba(0,0,0,.5)}',
    '.ts-chev{color:rgba(0,0,0,.55);transition:transform .15s}',
    '.ts-open .ts-chev{transform:rotate(180deg)}',
    '.ts-pop{position:absolute;z-index:1000;left:0;right:0;top:100%;margin-top:4px;background:#fff;border:1px solid rgba(0,0,0,.2);',
    'border-radius:4px;box-shadow:0 8px 24px rgba(0,0,0,.18);max-height:280px;overflow:auto;padding:4px 0}',
    '.ts-row{display:flex;align-items:center;gap:6px;padding:8px 12px;cursor:pointer;user-select:none}',
    '.ts-row .ts-tw{width:14px;flex:none;text-align:center;color:rgba(0,0,0,.55);transition:transform .12s}',
    '.ts-branch{font-weight:600;color:rgba(0,0,0,.62)}',
    '.ts-branch.ts-expanded .ts-tw{transform:rotate(90deg)}',
    '.ts-leaf:hover,.ts-active{background:rgba(63,81,181,.1)}',
    '.ts-branch:hover{background:rgba(0,0,0,.04)}',
    '.ts-selected{background:rgba(63,81,181,.18);font-weight:600}',
    '.ts-check{margin-left:auto;color:#3f51b5}',
    '.ts-empty{padding:10px 12px;color:rgba(0,0,0,.5)}',
    '.ts-err{font-size:12px;color:#dd2c00;margin-top:4px}'
  ].join('');

  function injectCss() {
    if (document.getElementById('tree-select-css')) { return; }
    var st = document.createElement('style');
    st.id = 'tree-select-css';
    st.appendChild(document.createTextNode(CSS));
    document.head.appendChild(st);
  }

  angular.module('treeSelect', []).component('treeSelect', {
    require: { ngModelCtrl: 'ngModel', formCtrl: '?^^form' },
    bindings: {
      data: '<',
      label: '@',
      placeholder: '@',
      disabled: '<?',
      expandAll: '<?',
      indent: '<?',
      separator: '@',
      valueAs: '@',      // 'id' (défaut) ou 'object' : ce que reçoit ng-model
      onChange: '&'
    },
    template:
      '<div class="ts" ng-class="{\'ts-open\': $ctrl.isOpen, \'ts-invalid\': $ctrl.showError()}">' +
      '  <span class="ts-label" ng-if="$ctrl.label">{{ $ctrl.label }}<span ng-if="$ctrl.isReq"> *</span></span>' +
      '  <button type="button" class="ts-btn" ng-click="$ctrl.toggle()" ng-keydown="$ctrl.onKey($event)"' +
      '          ng-disabled="$ctrl.disabled" aria-haspopup="tree" aria-expanded="{{ $ctrl.isOpen }}">' +
      '    <span ng-class="{\'ts-ph\': !$ctrl.selectedText()}">{{ $ctrl.selectedText() || $ctrl.placeholder || \'Sélectionner…\' }}</span>' +
      '    <span class="ts-chev" aria-hidden="true">&#9662;</span>' +
      '  </button>' +
      '  <div class="ts-pop" role="tree" ng-if="$ctrl.isOpen">' +
      '    <div class="ts-empty" ng-if="!$ctrl.visible.length">Aucune donnée</div>' +
      '    <div class="ts-row" ng-repeat="r in $ctrl.visible track by r.id" role="treeitem"' +
      '         ng-class="{\'ts-branch\': !r.leaf, \'ts-leaf\': r.leaf, \'ts-expanded\': !r.leaf && $ctrl.isExpanded(r),' +
      '                    \'ts-active\': $ctrl.activeId === r.id, \'ts-selected\': r.leaf && $ctrl.selectedId === r.id}"' +
      '         ng-style="{\'padding-left\': (12 + r.depth * $ctrl.indentPx) + \'px\'}"' +
      '         aria-selected="{{ r.leaf && $ctrl.selectedId === r.id }}"' +
      '         ng-click="$ctrl.clickRow(r)">' +
      '      <span class="ts-tw" aria-hidden="true">{{ r.leaf ? \'\' : \'&#9656;\' }}</span>' +
      '      <span>{{ r.name }}</span>' +
      '      <span class="ts-check" ng-if="r.leaf && $ctrl.selectedId === r.id">&#10003;</span>' +
      '    </div>' +
      '  </div>' +
      '  <div class="ts-err" ng-if="$ctrl.showError()">Ce champ est obligatoire.</div>' +
      '</div>',
    controller: ['$element', '$document', '$scope', '$timeout', '$attrs', TreeSelectController]
  });

  function TreeSelectController($element, $document, $scope, $timeout, $attrs) {
    var ctrl = this;
    var byId = {};
    var expanded = {};
    var lastSignature = null;
    var outsideHandler;

    ctrl.items = [];
    ctrl.visible = [];
    ctrl.isOpen = false;
    ctrl.selectedId = null;
    ctrl.activeId = null;
    ctrl.isReq = false;

    ctrl.$onInit = function () {
      injectCss();
      ctrl.indentPx = angular.isNumber(ctrl.indent) ? ctrl.indent : 18;
      ctrl.sep = ctrl.separator || ' / ';
      ctrl.asObject = ctrl.valueAs === 'object';
      if (ctrl.expandAll === undefined) { ctrl.expandAll = true; }

      ctrl.ngModelCtrl.$render = function () {
        var v = ctrl.ngModelCtrl.$viewValue;
        ctrl.selectedId = idOf(v);
        ctrl.fallbackText = (v && typeof v === 'object' && v.name) ? v.name : '';
      };
      // Valeur « vide » = pas d'id (null, '', {} ou objet sans id). Le validateur natif `required`
      // (attribut required / ng-required) s'appuie sur $isEmpty : form.salle.$error.required fonctionne.
      ctrl.ngModelCtrl.$isEmpty = function (v) {
        v = idOf(v);
        return v === undefined || v === null || v === '' || v !== v;
      };

      // Astérisque du libellé : suit l'attribut required / ng-required
      function readRequired(v) { return v === '' || (!!v && v !== 'false'); }
      ctrl.isReq = readRequired($attrs.required);
      $attrs.$observe('required', function (v) { ctrl.isReq = readRequired(v); });

      // Fermeture au clic extérieur. composedPath() est évalué au moment du clic :
      // il reste fiable même si l'élément cliqué a été retiré du DOM par le re-rendu.
      outsideHandler = function (e) {
        var path = e.composedPath ? e.composedPath() : [];
        if (ctrl.isOpen && path.indexOf($element[0]) === -1) {
          $scope.$apply(function () { ctrl.close(); });
        }
      };
      $document[0].addEventListener('click', outsideHandler);
    };

    ctrl.$onDestroy = function () { $document[0].removeEventListener('click', outsideHandler); };

    // Reconstruit l'arbre dès que les données changent (nouvelle référence, push(), chargement asynchrone…)
    ctrl.$doCheck = function () {
      var sig = signature(ctrl.data);
      if (sig !== lastSignature) { lastSignature = sig; build(ctrl.data); }
    };

    function idOf(v) { return (v !== null && typeof v === 'object') ? v.id : v; }

    /* ---------- données ---------- */
    function flatten(a) {
      if (a === null || a === undefined) { return []; }
      return angular.isArray(a) ? a.reduce(function (acc, x) { return acc.concat(flatten(x)); }, []) : [a];
    }

    function signature(data) {
      var parts = [];
      (function walk(nodes) {
        flatten(nodes).forEach(function (n) { parts.push(n.id + ':' + n.name + ':' + n.isLeaf); walk(n.children); });
      })(data);
      return parts.join('|');
    }

    function build(data) {
      var items = [];
      byId = {};
      (function walk(nodes, depth, path) {
        flatten(nodes).forEach(function (node) {
          var kids = flatten(node.children);
          var leaf = typeof node.isLeaf === 'boolean' ? node.isLeaf : kids.length === 0;
          var names = path.concat(node.name);
          var item = { id: node.id, name: node.name, leaf: leaf, depth: depth, path: names, node: node, children: [] };
          items.push(item);
          byId[node.id] = item;
          if (!leaf && ctrl.expandAll && expanded[node.id] === undefined) { expanded[node.id] = true; }
          walk(kids, depth + 1, names);
        });
      })(data, 0, []);

      // lien parent → enfants directs (pour l'affichage replié / déplié)
      (function link(nodes, parent) {
        flatten(nodes).forEach(function (node) {
          var it = byId[node.id];
          it.parentId = parent ? parent.id : null;
          if (parent) { parent.children.push(it); }
          link(node.children, it);
        });
      })(data, null);

      ctrl.items = items;
      refresh();
      if (!items.length && typeof console !== 'undefined' && ctrl.data !== undefined) {
        console.warn('[tree-select] aucune donnée à afficher. data =', ctrl.data);
      }
    }

    function refresh() {
      var rows = [];
      (function walk(list) {
        list.forEach(function (it) {
          rows.push(it);
          if (!it.leaf && expanded[it.id]) { walk(it.children); }
        });
      })(ctrl.items.filter(function (it) { return it.parentId === null; }));
      ctrl.visible = rows;
    }

    /* ---------- état ---------- */
    ctrl.isExpanded = function (r) { return !!expanded[r.id]; };

    ctrl.selectedText = function () {
      var it = byId[ctrl.selectedId];
      return it ? it.path.join(ctrl.sep) : (ctrl.fallbackText || '');
    };

    ctrl.showError = function () {
      var m = ctrl.ngModelCtrl;
      return !!m.$error.required && (m.$touched || !!(ctrl.formCtrl && ctrl.formCtrl.$submitted));
    };

    ctrl.open = function () {
      if (ctrl.disabled) { return; }
      ctrl.isOpen = true;
      var sel = byId[ctrl.selectedId];
      if (sel) { expandAncestors(sel); }
      refresh();
      ctrl.activeId = sel ? sel.id : (ctrl.visible[0] && ctrl.visible[0].id);
      scrollToActive();
    };
    ctrl.close = function () {
      if (ctrl.isOpen) { ctrl.isOpen = false; ctrl.ngModelCtrl.$setTouched(); }
    };
    ctrl.toggle = function () { ctrl.isOpen ? ctrl.close() : ctrl.open(); };

    function expandAncestors(it) {
      var p = it.parentId !== null && it.parentId !== undefined ? byId[it.parentId] : null;
      while (p) { expanded[p.id] = true; p = p.parentId !== null ? byId[p.parentId] : null; }
    }

    /* ---------- interactions ---------- */
    ctrl.clickRow = function (r) {
      ctrl.activeId = r.id;
      if (!r.leaf) {                       // parent : déplier / replier, jamais sélectionné
        expanded[r.id] = !expanded[r.id];
        refresh();
        return;
      }
      choose(r);
    };

    function choose(r) {
      ctrl.selectedId = r.id;
      ctrl.ngModelCtrl.$setViewValue(ctrl.asObject ? r.node : r.id);
      ctrl.fallbackText = '';
      ctrl.ngModelCtrl.$setTouched();
      ctrl.isOpen = false;
      ctrl.onChange({ leaf: r.node, path: r.path });
    }

    ctrl.onKey = function (e) {
      var k = e.key;
      if (!ctrl.isOpen) {
        if (k === 'ArrowDown' || k === 'Enter' || k === ' ') { e.preventDefault(); ctrl.open(); }
        return;
      }
      var rows = ctrl.visible;
      var i = rows.findIndex(function (r) { return r.id === ctrl.activeId; });
      var cur = i >= 0 ? rows[i] : null;
      switch (k) {
        case 'ArrowDown': e.preventDefault(); ctrl.activeId = rows[Math.min(rows.length - 1, i + 1)].id; scrollToActive(); break;
        case 'ArrowUp': e.preventDefault(); ctrl.activeId = rows[Math.max(0, i - 1)].id; scrollToActive(); break;
        case 'ArrowRight': if (cur && !cur.leaf && !expanded[cur.id]) { e.preventDefault(); expanded[cur.id] = true; refresh(); } break;
        case 'ArrowLeft': if (cur && !cur.leaf && expanded[cur.id]) { e.preventDefault(); expanded[cur.id] = false; refresh(); } break;
        case 'Enter': case ' ': e.preventDefault(); if (cur) { ctrl.clickRow(cur); } break;
        case 'Escape': e.preventDefault(); ctrl.close(); break;
        case 'Tab': ctrl.close(); break;
      }
    };

    function scrollToActive() {
      $timeout(function () {
        var el = $element[0].querySelector('.ts-active');
        if (el && el.scrollIntoView) { el.scrollIntoView({ block: 'nearest' }); }
      });
    }
  }
})();