(function(){function r(e,n,t){function o(i,f){if(!n[i]){if(!e[i]){var c="function"==typeof require&&require;if(!f&&c)return c(i,!0);if(u)return u(i,!0);var a=new Error("Cannot find module '"+i+"'");throw a.code="MODULE_NOT_FOUND",a}var p=n[i]={exports:{}};e[i][0].call(p.exports,function(r){var n=e[i][1][r];return o(n||r)},p,p.exports,r,e,n,t)}return n[i].exports}for(var u="function"==typeof require&&require,i=0;i<t.length;i++)o(t[i]);return o}return r})()({1:[function(require,module,exports){
"use strict";

var _ShortcodeAtts = require("../components/ShortcodeAtts");
function _typeof(o) { "@babel/helpers - typeof"; return _typeof = "function" == typeof Symbol && "symbol" == typeof Symbol.iterator ? function (o) { return typeof o; } : function (o) { return o && "function" == typeof Symbol && o.constructor === Symbol && o !== Symbol.prototype ? "symbol" : typeof o; }, _typeof(o); }
function ownKeys(e, r) { var t = Object.keys(e); if (Object.getOwnPropertySymbols) { var o = Object.getOwnPropertySymbols(e); r && (o = o.filter(function (r) { return Object.getOwnPropertyDescriptor(e, r).enumerable; })), t.push.apply(t, o); } return t; }
function _objectSpread(e) { for (var r = 1; r < arguments.length; r++) { var t = null != arguments[r] ? arguments[r] : {}; r % 2 ? ownKeys(Object(t), !0).forEach(function (r) { _defineProperty(e, r, t[r]); }) : Object.getOwnPropertyDescriptors ? Object.defineProperties(e, Object.getOwnPropertyDescriptors(t)) : ownKeys(Object(t)).forEach(function (r) { Object.defineProperty(e, r, Object.getOwnPropertyDescriptor(t, r)); }); } return e; }
function _defineProperty(e, r, t) { return (r = _toPropertyKey(r)) in e ? Object.defineProperty(e, r, { value: t, enumerable: !0, configurable: !0, writable: !0 }) : e[r] = t, e; }
function _toPropertyKey(t) { var i = _toPrimitive(t, "string"); return "symbol" == _typeof(i) ? i : i + ""; }
function _toPrimitive(t, e) { if ("object" != _typeof(t) && "function" != typeof t || !t) return t; for (var i, o, r = _toPrimitive.call, n = "undefined" != typeof Symbol && null != (i = t[Symbol.toPrimitive]), f = n ? 1 : 2; f--;) if ((n || "function" == typeof (i = "string" === e == !f ? t.valueOf : t.toString)) && ("object" != _typeof(o = n ? r.call(i, t, e || "default") : r.call(i, t)) && "function" != typeof o || !o)) return o; throw new TypeError(n ? "@@toPrimitive must return a primitive value." : "Cannot convert object to primitive value"); }
var __ = wp.i18n.__;
var registerBlockType = wp.blocks.registerBlockType;
var InspectorControls = wp.blockEditor.InspectorControls;
var Fragment = wp.element.Fragment;
var _wp$components = wp.components,
  Disabled = _wp$components.Disabled,
  PanelBody = _wp$components.PanelBody;
var _wp = wp,
  ServerSideRender = _wp.serverSideRender;
registerBlockType('masvideos/tv-shows', {
  title: __('TV Shows Block', 'masvideos'),
  icon: 'welcome-view-site',
  category: 'masvideos-blocks',
  edit: function edit(props) {
    var attributes = props.attributes,
      className = props.className,
      setAttributes = props.setAttributes;
    var onChangeShortcodeAtts = function onChangeShortcodeAtts(newShortcodeAtts) {
      setAttributes(_objectSpread({}, newShortcodeAtts));
    };
    return wp.element.createElement(Fragment, null, wp.element.createElement(InspectorControls, null, wp.element.createElement(PanelBody, {
      title: __('TV Shows Attributes', 'masvideos'),
      initialOpen: true
    }, wp.element.createElement(_ShortcodeAtts.ShortcodeAtts, {
      postType: "tv_show",
      catTaxonomy: "tv_show_genre",
      tagTaxonomy: "tv_show_tag",
      attributes: _objectSpread({}, attributes),
      updateShortcodeAtts: onChangeShortcodeAtts
    }))), wp.element.createElement(Disabled, null, wp.element.createElement(ServerSideRender, {
      block: "masvideos/tv-shows",
      attributes: attributes
    })));
  },
  save: function save() {
    // Rendering in PHP
    return null;
  }
});

},{"../components/ShortcodeAtts":5}],2:[function(require,module,exports){
"use strict";

Object.defineProperty(exports, "__esModule", {
  value: true
});
exports.Item = void 0;
/**
 * Item Component.
 *
 * @param {string} itemTitle - Current item title.
 * @param {function} clickHandler - this is the handling function for the add/remove function
 * @param {Integer} itemId - Current item ID
 * @param icon
 * @returns {*} Item HTML.
 */
var Item = exports.Item = function Item(_ref) {
  var _ref$title = _ref.title,
    _ref$title2 = _ref$title === void 0 ? {} : _ref$title,
    itemTitle = _ref$title2.rendered,
    name = _ref.name,
    clickHandler = _ref.clickHandler,
    itemId = _ref.id,
    icon = _ref.icon;
  return wp.element.createElement("article", {
    className: "item"
  }, wp.element.createElement("div", {
    className: "item-body"
  }, wp.element.createElement("h3", {
    className: "item-title"
  }, itemTitle, name)), wp.element.createElement("button", {
    onClick: function onClick() {
      return clickHandler(itemId);
    }
  }, icon));
};

},{}],3:[function(require,module,exports){
"use strict";

Object.defineProperty(exports, "__esModule", {
  value: true
});
exports.ItemList = void 0;
var _Item = require("./Item");
function _extends() { return _extends = Object.assign ? Object.assign.bind() : function (n) { for (var e = 1; e < arguments.length; e++) { var t = arguments[e]; for (var r in t) ({}).hasOwnProperty.call(t, r) && (n[r] = t[r]); } return n; }, _extends.apply(null, arguments); }
var __ = wp.i18n.__;

/**
 * ItemList Component
 * @param object props - Component props.
 * @returns {*}
 * @constructor
 */
var ItemList = exports.ItemList = function ItemList(props) {
  var _props$filtered = props.filtered,
    filtered = _props$filtered === void 0 ? false : _props$filtered,
    _props$loading = props.loading,
    loading = _props$loading === void 0 ? false : _props$loading,
    _props$items = props.items,
    items = _props$items === void 0 ? [] : _props$items,
    _props$action = props.action,
    action = _props$action === void 0 ? function () {} : _props$action,
    _props$icon = props.icon,
    icon = _props$icon === void 0 ? null : _props$icon;
  if (loading) {
    return wp.element.createElement("p", {
      className: "loading-items"
    }, __('Loading ...', 'masvideos'));
  }
  if (filtered && items.length < 1) {
    return wp.element.createElement("div", {
      className: "item-list"
    }, wp.element.createElement("p", null, __('Your query yielded no results, please try again.', 'masvideos')));
  }
  if (!items || items.length < 1) {
    return wp.element.createElement("p", {
      className: "no-items"
    }, __('Not found.', 'masvideos'));
  }
  return wp.element.createElement("div", {
    className: "item-list"
  }, items.map(function (item) {
    return wp.element.createElement(_Item.Item, _extends({
      key: item.id
    }, item, {
      clickHandler: action,
      icon: icon
    }));
  }));
};

},{"./Item":2}],4:[function(require,module,exports){
"use strict";

function _typeof(o) { "@babel/helpers - typeof"; return _typeof = "function" == typeof Symbol && "symbol" == typeof Symbol.iterator ? function (o) { return typeof o; } : function (o) { return o && "function" == typeof Symbol && o.constructor === Symbol && o !== Symbol.prototype ? "symbol" : typeof o; }, _typeof(o); }
Object.defineProperty(exports, "__esModule", {
  value: true
});
exports.PostSelector = void 0;
var _ItemList = require("./ItemList");
var api = _interopRequireWildcard(require("../utils/api"));
var _usefulFuncs = require("../utils/useful-funcs");
var cache;
function _interopRequireWildcard(e, t) { if (!t && e && e.__esModule) return e; var r, c, a = Object.defineProperty, n = { __proto__: null, default: e }; if (Object(e) !== e) return n; if (cache || "function" != typeof WeakMap || (cache = new WeakMap()), cache) { if (cache.has(e)) return cache.get(e); cache.set(e, n); } for (c in e) "default" !== c && {}.hasOwnProperty.call(e, c) && ((r = a && Object.getOwnPropertyDescriptor(e, c)) && (r.get || r.set) ? a(n, c, r) : n[c] = e[c]); return n; }
function _toConsumableArray(r) { var a = _iterableToArray(r); return a === r ? _arrayLikeToArray(r) : a || _unsupportedIterableToArray(r) || _nonIterableSpread(); }
function _nonIterableSpread() { throw new TypeError("Invalid attempt to spread non-iterable instance.\nIn order to be iterable, non-array objects must have a [Symbol.iterator]() method."); }
function _unsupportedIterableToArray(r, a) { if (r) { if ("string" == typeof r) return _arrayLikeToArray(r, a); var t = {}.toString.call(r).slice(8, -1); return "Object" === t && r.constructor && (t = r.constructor.name), "Map" === t || "Set" === t ? Array.from(r) : "Arguments" === t || /^(?:Ui|I)nt(?:8|16|32)(?:Clamped)?Array$/.test(t) ? _arrayLikeToArray(r, a) : void 0; } }
function _iterableToArray(r) { var e = "undefined" != typeof Symbol && r[Symbol.iterator] || r["@@iterator"]; if (Array.isArray(r) && (null == e || e === ("undefined" != typeof Symbol && [][Symbol.iterator]) || e === []["@@iterator"])) return r; if (null != e) { for (var t, o = [], a = e.call(r); !(t = a.next()).done;) o.push(t.value); return o; } }
function _arrayLikeToArray(r, a) { (null == a || a > r.length) && (a = r.length); for (var e = 0, n = Array(a); e < a; e++) n[e] = r[e]; return n; }
function ownKeys(e, r) { var t = Object.keys(e); if (Object.getOwnPropertySymbols) { var o = Object.getOwnPropertySymbols(e); r && (o = o.filter(function (r) { return Object.getOwnPropertyDescriptor(e, r).enumerable; })), t.push.apply(t, o); } return t; }
function _objectSpread(e) { for (var r = 1; r < arguments.length; r++) { var t = null != arguments[r] ? arguments[r] : {}; r % 2 ? ownKeys(Object(t), !0).forEach(function (r) { _defineProperty(e, r, t[r]); }) : Object.getOwnPropertyDescriptors ? Object.defineProperties(e, Object.getOwnPropertyDescriptors(t)) : ownKeys(Object(t)).forEach(function (r) { Object.defineProperty(e, r, Object.getOwnPropertyDescriptor(t, r)); }); } return e; }
function _defineProperty(e, r, t) { return (r = _toPropertyKey(r)) in e ? Object.defineProperty(e, r, { value: t, enumerable: !0, configurable: !0, writable: !0 }) : e[r] = t, e; }
function _classCallCheck(a, o) { if (!{}.isPrototypeOf.call(o.prototype, a)) throw new TypeError("Cannot call a class as a function"); }
function _defineProperties(e, r) { for (var t = 0; t < r.length; t++) { var o = r[t]; o.enumerable = o.enumerable || !1, o.configurable = !0, "value" in o && (o.writable = !0), Object.defineProperty(e, _toPropertyKey(o.key), o); } }
function _createClass(e, r, t) { return r && _defineProperties(e.prototype, r), t && _defineProperties(e, t), Object.defineProperty(e, "prototype", { writable: !1 }), e; }
function _toPropertyKey(t) { var i = _toPrimitive(t, "string"); return "symbol" == _typeof(i) ? i : i + ""; }
function _toPrimitive(t, e) { if ("object" != _typeof(t) && "function" != typeof t || !t) return t; for (var i, o, r = _toPrimitive.call, n = "undefined" != typeof Symbol && null != (i = t[Symbol.toPrimitive]), f = n ? 1 : 2; f--;) if ((n || "function" == typeof (i = "string" === e == !f ? t.valueOf : t.toString)) && ("object" != _typeof(o = n ? r.call(i, t, e || "default") : r.call(i, t)) && "function" != typeof o || !o)) return o; throw new TypeError(n ? "@@toPrimitive must return a primitive value." : "Cannot convert object to primitive value"); }
function _callSuper(t, o, e) { return o = _getPrototypeOf(o), _possibleConstructorReturn(t, _isNativeReflectConstruct() ? Reflect.construct(o, e || [], _getPrototypeOf(t).constructor) : o.apply(t, e)); }
function _possibleConstructorReturn(t, e) { if (e && ("object" == _typeof(e) || "function" == typeof e)) return e; if (void 0 !== e) throw new TypeError("Derived constructors may only return object or undefined"); return _assertThisInitialized(t); }
function _assertThisInitialized(e) { if (void 0 === e) throw new ReferenceError("this hasn't been initialised - super() hasn't been called"); return e; }
function _isNativeReflectConstruct() { try { var t = !Boolean.prototype.valueOf.call(Reflect.construct(Boolean, [], function () {})); } catch (t) {} return (_isNativeReflectConstruct = function _isNativeReflectConstruct() { return !!t; })(); }
function _getPrototypeOf(t) { return _getPrototypeOf = Object.setPrototypeOf ? Object.getPrototypeOf.bind() : function (t) { return t.__proto__ || Object.getPrototypeOf(t); }, _getPrototypeOf(t); }
function _inherits(t, e) { if ("function" != typeof e && null !== e) throw new TypeError("Super expression must either be null or a function"); t.prototype = Object.create(e && e.prototype, { constructor: { value: t, writable: !0, configurable: !0 } }), Object.defineProperty(t, "prototype", { writable: !1 }), e && _setPrototypeOf(t, e); }
function _setPrototypeOf(t, e) { return _setPrototypeOf = Object.setPrototypeOf ? Object.setPrototypeOf.bind() : function (t, e) { return t.__proto__ = e, t; }, _setPrototypeOf(t, e); }
var __ = wp.i18n.__;
var Icon = wp.components.Icon;
var Component = wp.element.Component;

/**
 * PostSelector Component
 */
var PostSelector = exports.PostSelector = /*#__PURE__*/function (_Component) {
  /**
   * Constructor for PostSelector Component.
   * Sets up state, and creates bindings for functions.
   * @param object props - current component properties.
   */
  function PostSelector(props) {
    var _this;
    _classCallCheck(this, PostSelector);
    _this = _callSuper(this, PostSelector, arguments);
    _this.props = props;
    _this.state = {
      posts: [],
      loading: false,
      type: props.postType || 'post',
      types: [],
      filter: '',
      filterLoading: false,
      filterPosts: [],
      initialLoading: false,
      selectedPosts: []
    };
    _this.addPost = _this.addPost.bind(_this);
    _this.removePost = _this.removePost.bind(_this);
    _this.handleInputFilterChange = _this.handleInputFilterChange.bind(_this);
    _this.doPostFilter = (0, _usefulFuncs.debounce)(_this.doPostFilter.bind(_this), 300);
    _this.getSelectedPostIds = _this.getSelectedPostIds.bind(_this);
    _this.getSelectedPosts = _this.getSelectedPosts.bind(_this);
    return _this;
  }

  /**
   * When the component mounts it calls this function.
   * Fetches posts types, selected posts then makes first call for posts
   */
  _inherits(PostSelector, _Component);
  return _createClass(PostSelector, [{
    key: "componentDidMount",
    value: function componentDidMount() {
      var _this2 = this;
      this.setState({
        initialLoading: true
      });
      api.getPostTypes().then(function (response) {
        _this2.setState({
          types: response
        }, function () {
          _this2.retrieveSelectedPosts().then(function (selectedPosts) {
            if (selectedPosts) {
              _this2.setState({
                initialLoading: false,
                selectedPosts: selectedPosts
              });
            } else {
              _this2.setState({
                initialLoading: false
              });
            }
          });
        });
      });
    }

    /**
     * GetPosts wrapper, builds the request argument based state and parameters passed/
     * @param {object} args - desired arguments (can be empty).
     * @returns {Promise<T>}
     */
  }, {
    key: "getPosts",
    value: function getPosts() {
      var _this3 = this;
      var args = arguments.length > 0 && arguments[0] !== undefined ? arguments[0] : {};
      var postIds = this.getSelectedPostIds();
      var defaultArgs = {
        per_page: 10,
        type: this.state.type,
        search: this.state.filter
      };
      var requestArguments = _objectSpread(_objectSpread({}, defaultArgs), args);
      requestArguments.restBase = this.state.types[this.state.type].rest_base;
      return api.getPosts(requestArguments).then(function (response) {
        if (requestArguments.search) {
          _this3.setState({
            filterPosts: response.filter(function (_ref) {
              var id = _ref.id;
              return postIds.indexOf(id) === -1;
            })
          });
          return response;
        }
        _this3.setState({
          posts: (0, _usefulFuncs.uniqueById)([].concat(_toConsumableArray(_this3.state.posts), _toConsumableArray(response)))
        });

        // return response to continue the chain
        return response;
      });
    }

    /**
     * Gets the selected posts by id from the `posts` state object and sorts them by their position in the selected array.
     * @returns Array of objects.
     */
  }, {
    key: "getSelectedPostIds",
    value: function getSelectedPostIds() {
      var selectedPostIds = this.props.selectedPostIds;
      if (selectedPostIds) {
        var postIds = Array.isArray(selectedPostIds) ? selectedPostIds : selectedPostIds.split(',');
        return postIds;
      }
      return [];
    }

    /**
     * Gets the selected posts by id from the `posts` state object and sorts them by their position in the selected array.
     * @returns Array of objects.
     */
  }, {
    key: "getSelectedPosts",
    value: function getSelectedPosts(postIds) {
      var postList = (0, _usefulFuncs.uniqueById)([].concat(_toConsumableArray(this.state.filterPosts), _toConsumableArray(this.state.posts)));
      var selectedPosts = postList.filter(function (_ref2) {
        var id = _ref2.id;
        return postIds.indexOf(id) !== -1;
      }).sort(function (a, b) {
        var aIndex = postIds.indexOf(a.id);
        var bIndex = postIds.indexOf(b.id);
        if (aIndex > bIndex) {
          return 1;
        }
        if (aIndex < bIndex) {
          return -1;
        }
        return 0;
      });
      this.setState({
        selectedPosts: selectedPosts
      });
    }

    /**
     * Makes the necessary api calls to fetch the selected posts and returns a promise.
     * @returns {*}
     */
  }, {
    key: "retrieveSelectedPosts",
    value: function retrieveSelectedPosts() {
      var _this$props = this.props,
        postType = _this$props.postType,
        selectedPostIds = _this$props.selectedPostIds;
      var types = this.state.types;
      var postIds = this.getSelectedPostIds().join(',');
      if (!postIds) {
        // return a fake promise that auto resolves.
        return new Promise(function (resolve) {
          return resolve();
        });
      }
      var post_args = {
        include: postIds,
        per_page: 100,
        postType: postType
      };
      if (this.props.postStatus) {
        post_args.status = this.props.postStatus;
      }
      return this.getPosts(_objectSpread({}, post_args));
    }

    /**
     * Adds desired post id to the selectedPostIds List
     * @param {Integer} post_id
     */
  }, {
    key: "addPost",
    value: function addPost(post_id) {
      if (this.state.filter) {
        var post = this.state.filterPosts.filter(function (p) {
          return p.id === post_id;
        });
        var posts = (0, _usefulFuncs.uniqueById)([].concat(_toConsumableArray(this.state.posts), _toConsumableArray(post)));
        this.setState({
          posts: posts
        });
      }
      if (this.props.selectSingle) {
        var selectedPostIds = [post_id];
        this.props.updateSelectedPostIds(selectedPostIds);
        this.getSelectedPosts(selectedPostIds);
      } else {
        var postIds = this.getSelectedPostIds();
        var _selectedPostIds = [].concat(_toConsumableArray(postIds), [post_id]);
        this.props.updateSelectedPostIds(_selectedPostIds);
        this.getSelectedPosts(_selectedPostIds);
      }
    }

    /**
     * Removes desired post id to the selectedPostIds List
     * @param {Integer} post_id
     */
  }, {
    key: "removePost",
    value: function removePost(post_id) {
      var postIds = this.getSelectedPostIds();
      var selectedPostIds = _toConsumableArray(postIds).filter(function (id) {
        return id !== post_id;
      });
      this.props.updateSelectedPostIds(selectedPostIds);
      this.getSelectedPosts(selectedPostIds);
    }

    /**
     * Handles the search box input value
     * @param string type - comes from the event object target.
     */
  }, {
    key: "handleInputFilterChange",
    value: function handleInputFilterChange() {
      var _this4 = this;
      var _ref3 = arguments.length > 0 && arguments[0] !== undefined ? arguments[0] : {},
        _ref3$target = _ref3.target,
        _ref3$target2 = _ref3$target === void 0 ? {} : _ref3$target,
        _ref3$target2$value = _ref3$target2.value,
        filter = _ref3$target2$value === void 0 ? '' : _ref3$target2$value;
      this.setState({
        filter: filter
      }, function () {
        if (!filter) {
          // remove filtered posts
          return _this4.setState({
            filteredPosts: [],
            filtering: false
          });
        }
        _this4.doPostFilter();
      });
    }

    /**
     * Actual api call for searching for query, this function is debounced in constructor.
     */
  }, {
    key: "doPostFilter",
    value: function doPostFilter() {
      var _this5 = this;
      var _this$state$filter = this.state.filter,
        filter = _this$state$filter === void 0 ? '' : _this$state$filter;
      if (!filter) {
        return;
      }
      this.setState({
        filtering: true,
        filterLoading: true
      });
      var post_args = {};
      if (this.props.postStatus) {
        post_args.status = this.props.postStatus;
      }
      this.getPosts(_objectSpread({}, post_args)).then(function () {
        _this5.setState({
          filterLoading: false
        });
      });
    }

    /**
     * Renders the PostSelector component.
     */
  }, {
    key: "render",
    value: function render() {
      var postList = this.state.filtering && !this.state.filterLoading ? this.state.filterPosts : [];
      var addIcon = wp.element.createElement(Icon, {
        icon: "plus"
      });
      var removeIcon = wp.element.createElement(Icon, {
        icon: "minus"
      });
      var searchinputuniqueId = 'searchinput-' + Math.random().toString(36).substr(2, 16);
      return wp.element.createElement("div", {
        className: "components-base-control components-post-selector"
      }, wp.element.createElement("div", {
        className: "components-base-control__field--selected"
      }, wp.element.createElement("h2", null, __('Search Post', 'masvideos')), wp.element.createElement(_ItemList.ItemList, {
        items: _toConsumableArray(this.state.selectedPosts),
        loading: this.state.initialLoading,
        action: this.removePost,
        icon: removeIcon
      })), wp.element.createElement("div", {
        className: "components-base-control__field"
      }, wp.element.createElement("label", {
        htmlFor: searchinputuniqueId,
        className: "components-base-control__label"
      }, wp.element.createElement(Icon, {
        icon: "search"
      })), wp.element.createElement("input", {
        className: "components-text-control__input",
        id: searchinputuniqueId,
        type: "search",
        placeholder: __('Please enter your search query...', 'masvideos'),
        value: this.state.filter,
        onChange: this.handleInputFilterChange
      }), wp.element.createElement(_ItemList.ItemList, {
        items: postList,
        loading: this.state.initialLoading || this.state.loading || this.state.filterLoading,
        filtered: this.state.filtering,
        action: this.addPost,
        icon: addIcon
      })));
    }
  }]);
}(Component);

},{"../utils/api":7,"../utils/useful-funcs":8,"./ItemList":3}],5:[function(require,module,exports){
"use strict";

function _typeof(o) { "@babel/helpers - typeof"; return _typeof = "function" == typeof Symbol && "symbol" == typeof Symbol.iterator ? function (o) { return typeof o; } : function (o) { return o && "function" == typeof Symbol && o.constructor === Symbol && o !== Symbol.prototype ? "symbol" : typeof o; }, _typeof(o); }
Object.defineProperty(exports, "__esModule", {
  value: true
});
exports.ShortcodeAtts = void 0;
var _PostSelector = require("./PostSelector");
var _TermSelector = require("./TermSelector");
function _classCallCheck(a, o) { if (!{}.isPrototypeOf.call(o.prototype, a)) throw new TypeError("Cannot call a class as a function"); }
function _defineProperties(e, r) { for (var t = 0; t < r.length; t++) { var o = r[t]; o.enumerable = o.enumerable || !1, o.configurable = !0, "value" in o && (o.writable = !0), Object.defineProperty(e, _toPropertyKey(o.key), o); } }
function _createClass(e, r, t) { return r && _defineProperties(e.prototype, r), t && _defineProperties(e, t), Object.defineProperty(e, "prototype", { writable: !1 }), e; }
function _toPropertyKey(t) { var i = _toPrimitive(t, "string"); return "symbol" == _typeof(i) ? i : i + ""; }
function _toPrimitive(t, e) { if ("object" != _typeof(t) && "function" != typeof t || !t) return t; for (var i, o, r = _toPrimitive.call, n = "undefined" != typeof Symbol && null != (i = t[Symbol.toPrimitive]), f = n ? 1 : 2; f--;) if ((n || "function" == typeof (i = "string" === e == !f ? t.valueOf : t.toString)) && ("object" != _typeof(o = n ? r.call(i, t, e || "default") : r.call(i, t)) && "function" != typeof o || !o)) return o; throw new TypeError(n ? "@@toPrimitive must return a primitive value." : "Cannot convert object to primitive value"); }
function _callSuper(t, o, e) { return o = _getPrototypeOf(o), _possibleConstructorReturn(t, _isNativeReflectConstruct() ? Reflect.construct(o, e || [], _getPrototypeOf(t).constructor) : o.apply(t, e)); }
function _possibleConstructorReturn(t, e) { if (e && ("object" == _typeof(e) || "function" == typeof e)) return e; if (void 0 !== e) throw new TypeError("Derived constructors may only return object or undefined"); return _assertThisInitialized(t); }
function _assertThisInitialized(e) { if (void 0 === e) throw new ReferenceError("this hasn't been initialised - super() hasn't been called"); return e; }
function _isNativeReflectConstruct() { try { var t = !Boolean.prototype.valueOf.call(Reflect.construct(Boolean, [], function () {})); } catch (t) {} return (_isNativeReflectConstruct = function _isNativeReflectConstruct() { return !!t; })(); }
function _getPrototypeOf(t) { return _getPrototypeOf = Object.setPrototypeOf ? Object.getPrototypeOf.bind() : function (t) { return t.__proto__ || Object.getPrototypeOf(t); }, _getPrototypeOf(t); }
function _inherits(t, e) { if ("function" != typeof e && null !== e) throw new TypeError("Super expression must either be null or a function"); t.prototype = Object.create(e && e.prototype, { constructor: { value: t, writable: !0, configurable: !0 } }), Object.defineProperty(t, "prototype", { writable: !1 }), e && _setPrototypeOf(t, e); }
function _setPrototypeOf(t, e) { return _setPrototypeOf = Object.setPrototypeOf ? Object.setPrototypeOf.bind() : function (t, e) { return t.__proto__ = e, t; }, _setPrototypeOf(t, e); }
var __ = wp.i18n.__;
var Component = wp.element.Component;
var _wp$components = wp.components,
  RangeControl = _wp$components.RangeControl,
  SelectControl = _wp$components.SelectControl,
  CheckboxControl = _wp$components.CheckboxControl;
var applyFilters = wp.hooks.applyFilters;

/**
 * ShortcodeAtts Component
 */
var ShortcodeAtts = exports.ShortcodeAtts = /*#__PURE__*/function (_Component) {
  /**
   * Constructor for ShortcodeAtts Component.
   * Sets up state, and creates bindings for functions.
   * @param object props - current component properties.
   */
  function ShortcodeAtts(props) {
    var _this;
    _classCallCheck(this, ShortcodeAtts);
    _this = _callSuper(this, ShortcodeAtts, arguments);
    _this.props = props;
    _this.onChangeLimit = _this.onChangeLimit.bind(_this);
    _this.onChangeColumns = _this.onChangeColumns.bind(_this);
    _this.onChangeOrderby = _this.onChangeOrderby.bind(_this);
    _this.onChangeOrder = _this.onChangeOrder.bind(_this);
    _this.onChangeIds = _this.onChangeIds.bind(_this);
    _this.onChangeCategory = _this.onChangeCategory.bind(_this);
    _this.onChangeGenre = _this.onChangeGenre.bind(_this);
    _this.onChangeTag = _this.onChangeTag.bind(_this);
    _this.onChangeFeatured = _this.onChangeFeatured.bind(_this);
    _this.onChangeTopRated = _this.onChangeTopRated.bind(_this);
    return _this;
  }
  _inherits(ShortcodeAtts, _Component);
  return _createClass(ShortcodeAtts, [{
    key: "onChangeLimit",
    value: function onChangeLimit(newLimit) {
      this.props.updateShortcodeAtts({
        limit: newLimit
      });
    }
  }, {
    key: "onChangeColumns",
    value: function onChangeColumns(newColumns) {
      this.props.updateShortcodeAtts({
        columns: newColumns
      });
    }
  }, {
    key: "onChangeOrderby",
    value: function onChangeOrderby(newOrderby) {
      this.props.updateShortcodeAtts({
        orderby: newOrderby
      });
    }
  }, {
    key: "onChangeOrder",
    value: function onChangeOrder(newOrder) {
      this.props.updateShortcodeAtts({
        order: newOrder
      });
    }
  }, {
    key: "onChangeIds",
    value: function onChangeIds(newIds) {
      this.props.updateShortcodeAtts({
        ids: newIds.join(',')
      });
    }
  }, {
    key: "onChangeCategory",
    value: function onChangeCategory(newCategory) {
      this.props.updateShortcodeAtts({
        category: newCategory.join(',')
      });
    }
  }, {
    key: "onChangeGenre",
    value: function onChangeGenre(newGenre) {
      this.props.updateShortcodeAtts({
        genre: newGenre.join(',')
      });
    }
  }, {
    key: "onChangeTag",
    value: function onChangeTag(newTag) {
      this.props.updateShortcodeAtts({
        tag: newTag.join(',')
      });
    }
  }, {
    key: "onChangeFeatured",
    value: function onChangeFeatured(newFeatured) {
      this.props.updateShortcodeAtts({
        featured: newFeatured
      });
    }
  }, {
    key: "onChangeTopRated",
    value: function onChangeTopRated(newTopRated) {
      this.props.updateShortcodeAtts({
        top_rated: newTopRated
      });
    }

    /**
     * Renders the ShortcodeAtts component.
     */
  }, {
    key: "render",
    value: function render() {
      var _this$props = this.props,
        attributes = _this$props.attributes,
        postType = _this$props.postType,
        catTaxonomy = _this$props.catTaxonomy,
        tagTaxonomy = _this$props.tagTaxonomy,
        _this$props$minLimit = _this$props.minLimit,
        minLimit = _this$props$minLimit === void 0 ? 1 : _this$props$minLimit,
        _this$props$maxLimit = _this$props.maxLimit,
        maxLimit = _this$props$maxLimit === void 0 ? 20 : _this$props$maxLimit,
        _this$props$minColumn = _this$props.minColumns,
        minColumns = _this$props$minColumn === void 0 ? 1 : _this$props$minColumn,
        _this$props$maxColumn = _this$props.maxColumns,
        maxColumns = _this$props$maxColumn === void 0 ? 6 : _this$props$maxColumn,
        hideFields = _this$props.hideFields;
      var limit = attributes.limit,
        columns = attributes.columns,
        orderby = attributes.orderby,
        order = attributes.order,
        ids = attributes.ids,
        category = attributes.category,
        genre = attributes.genre,
        tag = attributes.tag,
        featured = attributes.featured,
        top_rated = attributes.top_rated;
      return wp.element.createElement("div", null, !(hideFields && hideFields.includes('limit')) ? wp.element.createElement(RangeControl, {
        label: __('Limit', 'masvideos'),
        value: limit,
        onChange: this.onChangeLimit,
        min: applyFilters('masvideos.component.shortcodeAtts.limit.min', minLimit),
        max: applyFilters('masvideos.component.shortcodeAtts.limit.max', maxLimit)
      }) : '', !(hideFields && hideFields.includes('columns')) ? wp.element.createElement(RangeControl, {
        label: __('Columns', 'masvideos'),
        value: columns,
        onChange: this.onChangeColumns,
        min: applyFilters('masvideos.component.shortcodeAtts.columns.min', minColumns),
        max: applyFilters('masvideos.component.shortcodeAtts.columns.max', maxColumns)
      }) : '', !(hideFields && hideFields.includes('orderby')) ? wp.element.createElement(SelectControl, {
        label: __('Orderby', 'masvideos'),
        value: orderby,
        options: applyFilters('masvideos.component.shortcodeAtts.orderby.options', [{
          label: __('Title', 'masvideos'),
          value: 'title'
        }, {
          label: __('Date', 'masvideos'),
          value: postType === 'movie' ? 'release_date' : 'date'
        }, {
          label: __('ID', 'masvideos'),
          value: 'id'
        }, {
          label: __('Random', 'masvideos'),
          value: 'rand'
        }], this.props),
        onChange: this.onChangeOrderby
      }) : '', !(hideFields && hideFields.includes('order')) ? wp.element.createElement(SelectControl, {
        label: __('Order', 'masvideos'),
        value: order,
        options: applyFilters('masvideos.component.shortcodeAtts.order.options', [{
          label: __('ASC', 'masvideos'),
          value: 'ASC'
        }, {
          label: __('DESC', 'masvideos'),
          value: 'DESC'
        }], this.props),
        onChange: this.onChangeOrder
      }) : '', !(hideFields && hideFields.includes('ids')) ? wp.element.createElement(_PostSelector.PostSelector, {
        postType: postType,
        selectedPostIds: ids ? ids.split(',').map(Number) : [],
        updateSelectedPostIds: this.onChangeIds
      }) : '', postType === 'video' && catTaxonomy && !(hideFields && hideFields.includes('category')) ? wp.element.createElement(_TermSelector.TermSelector, {
        postType: postType,
        taxonomy: catTaxonomy,
        title: __('Search Category', 'masvideos'),
        selectedTermIds: category ? category.split(',').map(Number) : [],
        updateSelectedTermIds: this.onChangeCategory
      }) : catTaxonomy && !(hideFields && hideFields.includes('genre')) ? wp.element.createElement(_TermSelector.TermSelector, {
        postType: postType,
        taxonomy: catTaxonomy,
        title: __('Search Genre', 'masvideos'),
        selectedTermIds: genre ? genre.split(',').map(Number) : [],
        updateSelectedTermIds: this.onChangeGenre
      }) : '', !(hideFields && hideFields.includes('tag')) ? wp.element.createElement(_TermSelector.TermSelector, {
        postType: postType,
        taxonomy: tagTaxonomy,
        title: __('Search Tag', 'masvideos'),
        selectedTermIds: tag ? tag.split(',').map(Number) : [],
        updateSelectedTermIds: this.onChangeTag
      }) : '', !(hideFields && hideFields.includes('featured')) ? wp.element.createElement(CheckboxControl, {
        label: __('Featured', 'masvideos'),
        help: __('Check to select featured posts.', 'masvideos'),
        checked: featured,
        onChange: this.onChangeFeatured
      }) : '', !(hideFields && hideFields.includes('top_rated')) ? wp.element.createElement(CheckboxControl, {
        label: __('Top Rated', 'masvideos'),
        help: __('Check to select top rated posts.', 'masvideos'),
        checked: top_rated,
        onChange: this.onChangeTopRated
      }) : '');
    }
  }]);
}(Component);

},{"./PostSelector":4,"./TermSelector":6}],6:[function(require,module,exports){
"use strict";

function _typeof(o) { "@babel/helpers - typeof"; return _typeof = "function" == typeof Symbol && "symbol" == typeof Symbol.iterator ? function (o) { return typeof o; } : function (o) { return o && "function" == typeof Symbol && o.constructor === Symbol && o !== Symbol.prototype ? "symbol" : typeof o; }, _typeof(o); }
Object.defineProperty(exports, "__esModule", {
  value: true
});
exports.TermSelector = void 0;
var _ItemList = require("./ItemList");
var api = _interopRequireWildcard(require("../utils/api"));
var _usefulFuncs = require("../utils/useful-funcs");
var cache;
function _interopRequireWildcard(e, t) { if (!t && e && e.__esModule) return e; var r, c, a = Object.defineProperty, n = { __proto__: null, default: e }; if (Object(e) !== e) return n; if (cache || "function" != typeof WeakMap || (cache = new WeakMap()), cache) { if (cache.has(e)) return cache.get(e); cache.set(e, n); } for (c in e) "default" !== c && {}.hasOwnProperty.call(e, c) && ((r = a && Object.getOwnPropertyDescriptor(e, c)) && (r.get || r.set) ? a(n, c, r) : n[c] = e[c]); return n; }
function _toConsumableArray(r) { var a = _iterableToArray(r); return a === r ? _arrayLikeToArray(r) : a || _unsupportedIterableToArray(r) || _nonIterableSpread(); }
function _nonIterableSpread() { throw new TypeError("Invalid attempt to spread non-iterable instance.\nIn order to be iterable, non-array objects must have a [Symbol.iterator]() method."); }
function _unsupportedIterableToArray(r, a) { if (r) { if ("string" == typeof r) return _arrayLikeToArray(r, a); var t = {}.toString.call(r).slice(8, -1); return "Object" === t && r.constructor && (t = r.constructor.name), "Map" === t || "Set" === t ? Array.from(r) : "Arguments" === t || /^(?:Ui|I)nt(?:8|16|32)(?:Clamped)?Array$/.test(t) ? _arrayLikeToArray(r, a) : void 0; } }
function _iterableToArray(r) { var e = "undefined" != typeof Symbol && r[Symbol.iterator] || r["@@iterator"]; if (Array.isArray(r) && (null == e || e === ("undefined" != typeof Symbol && [][Symbol.iterator]) || e === []["@@iterator"])) return r; if (null != e) { for (var t, o = [], a = e.call(r); !(t = a.next()).done;) o.push(t.value); return o; } }
function _arrayLikeToArray(r, a) { (null == a || a > r.length) && (a = r.length); for (var e = 0, n = Array(a); e < a; e++) n[e] = r[e]; return n; }
function ownKeys(e, r) { var t = Object.keys(e); if (Object.getOwnPropertySymbols) { var o = Object.getOwnPropertySymbols(e); r && (o = o.filter(function (r) { return Object.getOwnPropertyDescriptor(e, r).enumerable; })), t.push.apply(t, o); } return t; }
function _objectSpread(e) { for (var r = 1; r < arguments.length; r++) { var t = null != arguments[r] ? arguments[r] : {}; r % 2 ? ownKeys(Object(t), !0).forEach(function (r) { _defineProperty(e, r, t[r]); }) : Object.getOwnPropertyDescriptors ? Object.defineProperties(e, Object.getOwnPropertyDescriptors(t)) : ownKeys(Object(t)).forEach(function (r) { Object.defineProperty(e, r, Object.getOwnPropertyDescriptor(t, r)); }); } return e; }
function _defineProperty(e, r, t) { return (r = _toPropertyKey(r)) in e ? Object.defineProperty(e, r, { value: t, enumerable: !0, configurable: !0, writable: !0 }) : e[r] = t, e; }
function _classCallCheck(a, o) { if (!{}.isPrototypeOf.call(o.prototype, a)) throw new TypeError("Cannot call a class as a function"); }
function _defineProperties(e, r) { for (var t = 0; t < r.length; t++) { var o = r[t]; o.enumerable = o.enumerable || !1, o.configurable = !0, "value" in o && (o.writable = !0), Object.defineProperty(e, _toPropertyKey(o.key), o); } }
function _createClass(e, r, t) { return r && _defineProperties(e.prototype, r), t && _defineProperties(e, t), Object.defineProperty(e, "prototype", { writable: !1 }), e; }
function _toPropertyKey(t) { var i = _toPrimitive(t, "string"); return "symbol" == _typeof(i) ? i : i + ""; }
function _toPrimitive(t, e) { if ("object" != _typeof(t) && "function" != typeof t || !t) return t; for (var i, o, r = _toPrimitive.call, n = "undefined" != typeof Symbol && null != (i = t[Symbol.toPrimitive]), f = n ? 1 : 2; f--;) if ((n || "function" == typeof (i = "string" === e == !f ? t.valueOf : t.toString)) && ("object" != _typeof(o = n ? r.call(i, t, e || "default") : r.call(i, t)) && "function" != typeof o || !o)) return o; throw new TypeError(n ? "@@toPrimitive must return a primitive value." : "Cannot convert object to primitive value"); }
function _callSuper(t, o, e) { return o = _getPrototypeOf(o), _possibleConstructorReturn(t, _isNativeReflectConstruct() ? Reflect.construct(o, e || [], _getPrototypeOf(t).constructor) : o.apply(t, e)); }
function _possibleConstructorReturn(t, e) { if (e && ("object" == _typeof(e) || "function" == typeof e)) return e; if (void 0 !== e) throw new TypeError("Derived constructors may only return object or undefined"); return _assertThisInitialized(t); }
function _assertThisInitialized(e) { if (void 0 === e) throw new ReferenceError("this hasn't been initialised - super() hasn't been called"); return e; }
function _isNativeReflectConstruct() { try { var t = !Boolean.prototype.valueOf.call(Reflect.construct(Boolean, [], function () {})); } catch (t) {} return (_isNativeReflectConstruct = function _isNativeReflectConstruct() { return !!t; })(); }
function _getPrototypeOf(t) { return _getPrototypeOf = Object.setPrototypeOf ? Object.getPrototypeOf.bind() : function (t) { return t.__proto__ || Object.getPrototypeOf(t); }, _getPrototypeOf(t); }
function _inherits(t, e) { if ("function" != typeof e && null !== e) throw new TypeError("Super expression must either be null or a function"); t.prototype = Object.create(e && e.prototype, { constructor: { value: t, writable: !0, configurable: !0 } }), Object.defineProperty(t, "prototype", { writable: !1 }), e && _setPrototypeOf(t, e); }
function _setPrototypeOf(t, e) { return _setPrototypeOf = Object.setPrototypeOf ? Object.setPrototypeOf.bind() : function (t, e) { return t.__proto__ = e, t; }, _setPrototypeOf(t, e); }
var __ = wp.i18n.__;
var Icon = wp.components.Icon;
var Component = wp.element.Component;

/**
 * TermSelector Component
 */
var TermSelector = exports.TermSelector = /*#__PURE__*/function (_Component) {
  /**
   * Constructor for TermSelector Component.
   * Sets up state, and creates bindings for functions.
   * @param object props - current component properties.
   */
  function TermSelector(props) {
    var _this;
    _classCallCheck(this, TermSelector);
    _this = _callSuper(this, TermSelector, arguments);
    _this.props = props;
    _this.state = {
      terms: [],
      loading: false,
      type: props.postType || 'post',
      taxonomy: props.taxonomy || 'category',
      taxonomies: [],
      filter: '',
      filterLoading: false,
      filterTerms: [],
      initialLoading: false
    };
    _this.addTerm = _this.addTerm.bind(_this);
    _this.removeTerm = _this.removeTerm.bind(_this);
    _this.handleInputFilterChange = _this.handleInputFilterChange.bind(_this);
    _this.doTermFilter = (0, _usefulFuncs.debounce)(_this.doTermFilter.bind(_this), 300);
    return _this;
  }

  /**
   * When the component mounts it calls this function.
   * Fetches terms taxonomies, selected terms then makes first call for terms
   */
  _inherits(TermSelector, _Component);
  return _createClass(TermSelector, [{
    key: "componentDidMount",
    value: function componentDidMount() {
      var _this2 = this;
      this.setState({
        initialLoading: true
      });
      api.getTaxonomies({
        type: this.state.type
      }).then(function (response) {
        _this2.setState({
          taxonomies: response
        }, function () {
          _this2.retrieveSelectedTerms().then(function () {
            _this2.setState({
              initialLoading: false
            });
          });
        });
      });
    }

    /**
     * GetTerms wrapper, builds the request argument based state and parameters passed/
     * @param {object} args - desired arguments (can be empty).
     * @returns {Promise<T>}
     */
  }, {
    key: "getTerms",
    value: function getTerms() {
      var _this3 = this;
      var args = arguments.length > 0 && arguments[0] !== undefined ? arguments[0] : {};
      var selectedTermIds = this.props.selectedTermIds;
      var defaultArgs = {
        per_page: 10,
        type: this.state.type,
        taxonomy: this.state.taxonomy,
        search: this.state.filter
      };
      var requestArguments = _objectSpread(_objectSpread({}, defaultArgs), args);
      requestArguments.restBase = this.state.taxonomies[this.state.taxonomy].rest_base;
      return api.getTerms(requestArguments).then(function (response) {
        if (requestArguments.search) {
          _this3.setState({
            filterTerms: response.filter(function (_ref) {
              var id = _ref.id;
              return selectedTermIds.indexOf(id) === -1;
            })
          });
          return response;
        }
        _this3.setState({
          terms: (0, _usefulFuncs.uniqueById)([].concat(_toConsumableArray(_this3.state.terms), _toConsumableArray(response)))
        });

        // return response to continue the chain
        return response;
      });
    }

    /**
     * Gets the selected terms by id from the `terms` state object and sorts them by their position in the selected array.
     * @returns Array of objects.
     */
  }, {
    key: "getSelectedTerms",
    value: function getSelectedTerms() {
      var _this4 = this;
      var selectedTermIds = this.props.selectedTermIds;
      return this.state.terms.filter(function (_ref2) {
        var id = _ref2.id;
        return selectedTermIds.indexOf(id) !== -1;
      }).sort(function (a, b) {
        var aIndex = _this4.props.selectedTermIds.indexOf(a.id);
        var bIndex = _this4.props.selectedTermIds.indexOf(b.id);
        if (aIndex > bIndex) {
          return 1;
        }
        if (aIndex < bIndex) {
          return -1;
        }
        return 0;
      });
    }

    /**
     * Makes the necessary api calls to fetch the selected terms and returns a promise.
     * @returns {*}
     */
  }, {
    key: "retrieveSelectedTerms",
    value: function retrieveSelectedTerms() {
      var _this$props = this.props,
        termType = _this$props.termType,
        selectedTermIds = _this$props.selectedTermIds;
      var taxonomies = this.state.taxonomies;
      if (selectedTermIds && !selectedTermIds.length > 0) {
        // return a fake promise that auto resolves.
        return new Promise(function (resolve) {
          return resolve();
        });
      }
      return this.getTerms({
        include: this.props.selectedTermIds.join(','),
        per_page: 100,
        termType: termType
      });
    }

    /**
     * Adds desired term id to the selectedTermIds List
     * @param {Integer} term_id
     */
  }, {
    key: "addTerm",
    value: function addTerm(term_id) {
      if (this.state.filter) {
        var term = this.state.filterTerms.filter(function (p) {
          return p.id === term_id;
        });
        var terms = (0, _usefulFuncs.uniqueById)([].concat(_toConsumableArray(this.state.terms), _toConsumableArray(term)));
        this.setState({
          terms: terms
        });
      }
      this.props.updateSelectedTermIds([].concat(_toConsumableArray(this.props.selectedTermIds), [term_id]));
    }

    /**
     * Removes desired term id to the selectedTermIds List
     * @param {Integer} term_id
     */
  }, {
    key: "removeTerm",
    value: function removeTerm(term_id) {
      this.props.updateSelectedTermIds(_toConsumableArray(this.props.selectedTermIds).filter(function (id) {
        return id !== term_id;
      }));
    }

    /**
     * Handles the search box input value
     * @param string type - comes from the event object target.
     */
  }, {
    key: "handleInputFilterChange",
    value: function handleInputFilterChange() {
      var _this5 = this;
      var _ref3 = arguments.length > 0 && arguments[0] !== undefined ? arguments[0] : {},
        _ref3$target = _ref3.target,
        _ref3$target2 = _ref3$target === void 0 ? {} : _ref3$target,
        _ref3$target2$value = _ref3$target2.value,
        filter = _ref3$target2$value === void 0 ? '' : _ref3$target2$value;
      this.setState({
        filter: filter
      }, function () {
        if (!filter) {
          // remove filtered terms
          return _this5.setState({
            filteredTerms: [],
            filtering: false
          });
        }
        _this5.doTermFilter();
      });
    }

    /**
     * Actual api call for searching for query, this function is debounced in constructor.
     */
  }, {
    key: "doTermFilter",
    value: function doTermFilter() {
      var _this6 = this;
      var _this$state$filter = this.state.filter,
        filter = _this$state$filter === void 0 ? '' : _this$state$filter;
      if (!filter) {
        return;
      }
      this.setState({
        filtering: true,
        filterLoading: true
      });
      this.getTerms().then(function () {
        _this6.setState({
          filterLoading: false
        });
      });
    }

    /**
     * Renders the TermSelector component.
     */
  }, {
    key: "render",
    value: function render() {
      var _this$props$title = this.props.title,
        title = _this$props$title === void 0 ? __('Search Term', 'masvideos') : _this$props$title;
      var isFiltered = this.state.filtering;
      var termList = isFiltered && !this.state.filterLoading ? this.state.filterTerms : [];
      var SelectedTermList = this.getSelectedTerms();
      var addIcon = wp.element.createElement(Icon, {
        icon: "plus"
      });
      var removeIcon = wp.element.createElement(Icon, {
        icon: "minus"
      });
      var searchinputuniqueId = 'searchinput-' + Math.random().toString(36).substr(2, 16);
      return wp.element.createElement("div", {
        className: "components-base-control components-term-selector"
      }, wp.element.createElement("div", {
        className: "components-base-control__field--selected"
      }, wp.element.createElement("h2", null, title), wp.element.createElement(_ItemList.ItemList, {
        items: SelectedTermList,
        loading: this.state.initialLoading,
        action: this.removeTerm,
        icon: removeIcon
      })), wp.element.createElement("div", {
        className: "components-base-control__field"
      }, wp.element.createElement("label", {
        htmlFor: searchinputuniqueId,
        className: "components-base-control__label"
      }, wp.element.createElement(Icon, {
        icon: "search"
      })), wp.element.createElement("input", {
        className: "components-text-control__input",
        id: searchinputuniqueId,
        type: "search",
        placeholder: __('Please enter your search query...', 'masvideos'),
        value: this.state.filter,
        onChange: this.handleInputFilterChange
      }), wp.element.createElement(_ItemList.ItemList, {
        items: termList,
        loading: this.state.initialLoading || this.state.loading || this.state.filterLoading,
        filtered: isFiltered,
        action: this.addTerm,
        icon: addIcon
      })));
    }
  }]);
}(Component);

},{"../utils/api":7,"../utils/useful-funcs":8,"./ItemList":3}],7:[function(require,module,exports){
"use strict";

Object.defineProperty(exports, "__esModule", {
  value: true
});
exports.getTerms = exports.getTaxonomies = exports.getPosts = exports.getPostTypes = void 0;
var _excluded = ["restBase"],
  _excluded2 = ["restBase"];
function _objectDestructuringEmpty(t) { if (null == t) throw new TypeError("Cannot destructure " + t); }
function _extends() { return _extends = Object.assign ? Object.assign.bind() : function (n) { for (var e = 1; e < arguments.length; e++) { var t = arguments[e]; for (var r in t) ({}).hasOwnProperty.call(t, r) && (n[r] = t[r]); } return n; }, _extends.apply(null, arguments); }
function _objectWithoutProperties(e, t) { if (null == e) return {}; var o, r, i = _objectWithoutPropertiesLoose(e, t); if (Object.getOwnPropertySymbols) { var n = Object.getOwnPropertySymbols(e); for (r = 0; r < n.length; r++) o = n[r], -1 === t.indexOf(o) && {}.propertyIsEnumerable.call(e, o) && (i[o] = e[o]); } return i; }
function _objectWithoutPropertiesLoose(r, e) { if (null == r) return {}; var t = {}; for (var n in r) if ({}.hasOwnProperty.call(r, n)) { if (-1 !== e.indexOf(n)) continue; t[n] = r[n]; } return t; }
var _wp = wp,
  apiFetch = _wp.apiFetch;

/**
 * Makes a get request to the PostTypes endpoint.
 *
 * @returns {Promise<any>}
 */
var getPostTypes = exports.getPostTypes = function getPostTypes() {
  return apiFetch({
    path: '/wp/v2/types'
  });
};

/**
 * Makes a get request to the desired post type and builds the query string based on an object.
 *
 * @param {string|boolean} restBase - rest base for the query.
 * @param {object} args
 * @returns {Promise<any>}
 */
var getPosts = exports.getPosts = function getPosts(_ref) {
  var _ref$restBase = _ref.restBase,
    restBase = _ref$restBase === void 0 ? false : _ref$restBase,
    args = _objectWithoutProperties(_ref, _excluded);
  var queryString = Object.keys(args).map(function (arg) {
    return "".concat(arg, "=").concat(args[arg]);
  }).join('&');
  var path = "/wp/v2/".concat(restBase, "?").concat(queryString, "&_embed");
  return apiFetch({
    path: path
  });
};

/**
 * Makes a get request to the PostType Taxonomies endpoint.
 *
 * @returns {Promise<any>}
 */
var getTaxonomies = exports.getTaxonomies = function getTaxonomies(_ref2) {
  var args = _extends({}, (_objectDestructuringEmpty(_ref2), _ref2));
  var queryString = Object.keys(args).map(function (arg) {
    return "".concat(arg, "=").concat(args[arg]);
  }).join('&');
  var path = "/wp/v2/taxonomies?".concat(queryString, "&_embed");
  return apiFetch({
    path: path
  });
};

/**
 * Makes a get request to the desired post type and builds the query string based on an object.
 *
 * @param {string|boolean} restBase - rest base for the query.
 * @param {object} args
 * @returns {Promise<any>}
 */
var getTerms = exports.getTerms = function getTerms(_ref3) {
  var _ref3$restBase = _ref3.restBase,
    restBase = _ref3$restBase === void 0 ? false : _ref3$restBase,
    args = _objectWithoutProperties(_ref3, _excluded2);
  var queryString = Object.keys(args).map(function (arg) {
    return "".concat(arg, "=").concat(args[arg]);
  }).join('&');
  var path = "/wp/v2/".concat(restBase, "?").concat(queryString, "&_embed");
  return apiFetch({
    path: path
  });
};

},{}],8:[function(require,module,exports){
"use strict";

Object.defineProperty(exports, "__esModule", {
  value: true
});
exports.uniqueById = exports.uniqueBy = exports.debounce = void 0;
/**
 * Returns a unique array of objects based on a desired key.
 * @param {array} arr - array of objects.
 * @param {string|int} key - key to filter objects by
 */
var uniqueBy = exports.uniqueBy = function uniqueBy(arr, key) {
  var keys = [];
  return arr.filter(function (item) {
    if (keys.indexOf(item[key]) !== -1) {
      return false;
    }
    return keys.push(item[key]);
  });
};

/**
 * Returns a unique array of objects based on the id property.
 * @param {array} arr - array of objects to filter.
 * @returns {*}
 */
var uniqueById = exports.uniqueById = function uniqueById(arr) {
  return uniqueBy(arr, 'id');
};

/**
 * Debounce a function by limiting how often it can run.
 * @param {function} func - callback function
 * @param {Integer} wait - Time in milliseconds how long it should wait.
 * @returns {Function}
 */
var debounce = exports.debounce = function debounce(func, wait) {
  var timeout = null;
  return function () {
    var context = this;
    var args = arguments;
    var later = function later() {
      func.apply(context, args);
    };
    clearTimeout(timeout);
    timeout = setTimeout(later, wait);
  };
};

},{}]},{},[1])
//# sourceMappingURL=data:application/json;charset=utf-8;base64,eyJ2ZXJzaW9uIjozLCJzb3VyY2VzIjpbIm5vZGVfbW9kdWxlcy9icm93c2VyLXBhY2svX3ByZWx1ZGUuanMiLCJhc3NldHMvZXNuZXh0L2Jsb2Nrcy90di1zaG93cy5qcyIsImFzc2V0cy9lc25leHQvY29tcG9uZW50cy9JdGVtLmpzIiwiYXNzZXRzL2VzbmV4dC9jb21wb25lbnRzL0l0ZW1MaXN0LmpzIiwiYXNzZXRzL2VzbmV4dC9jb21wb25lbnRzL1Bvc3RTZWxlY3Rvci5qcyIsImFzc2V0cy9lc25leHQvY29tcG9uZW50cy9TaG9ydGNvZGVBdHRzLmpzIiwiYXNzZXRzL2VzbmV4dC9jb21wb25lbnRzL1Rlcm1TZWxlY3Rvci5qcyIsImFzc2V0cy9lc25leHQvdXRpbHMvYXBpLmpzIiwiYXNzZXRzL2VzbmV4dC91dGlscy91c2VmdWwtZnVuY3MuanMiXSwibmFtZXMiOltdLCJtYXBwaW5ncyI6IkFBQUE7OztBQ0FBLElBQUEsY0FBQSxHQUFBLE9BQUE7QUFBNEQsU0FBQSxRQUFBLENBQUEsc0NBQUEsT0FBQSx3QkFBQSxNQUFBLHVCQUFBLE1BQUEsQ0FBQSxRQUFBLGFBQUEsQ0FBQSxrQkFBQSxDQUFBLGdCQUFBLENBQUEsV0FBQSxDQUFBLHlCQUFBLE1BQUEsSUFBQSxDQUFBLENBQUEsV0FBQSxLQUFBLE1BQUEsSUFBQSxDQUFBLEtBQUEsTUFBQSxDQUFBLFNBQUEscUJBQUEsQ0FBQSxLQUFBLE9BQUEsQ0FBQSxDQUFBO0FBQUEsU0FBQSxRQUFBLENBQUEsRUFBQSxDQUFBLFFBQUEsQ0FBQSxHQUFBLE1BQUEsQ0FBQSxJQUFBLENBQUEsQ0FBQSxPQUFBLE1BQUEsQ0FBQSxxQkFBQSxRQUFBLENBQUEsR0FBQSxNQUFBLENBQUEscUJBQUEsQ0FBQSxDQUFBLEdBQUEsQ0FBQSxLQUFBLENBQUEsR0FBQSxDQUFBLENBQUEsTUFBQSxXQUFBLENBQUEsV0FBQSxNQUFBLENBQUEsd0JBQUEsQ0FBQSxDQUFBLEVBQUEsQ0FBQSxFQUFBLFVBQUEsT0FBQSxDQUFBLENBQUEsSUFBQSxDQUFBLEtBQUEsQ0FBQSxDQUFBLEVBQUEsQ0FBQSxZQUFBLENBQUE7QUFBQSxTQUFBLGNBQUEsQ0FBQSxhQUFBLENBQUEsTUFBQSxDQUFBLEdBQUEsU0FBQSxDQUFBLE1BQUEsRUFBQSxDQUFBLFVBQUEsQ0FBQSxXQUFBLFNBQUEsQ0FBQSxDQUFBLElBQUEsU0FBQSxDQUFBLENBQUEsUUFBQSxDQUFBLE9BQUEsT0FBQSxDQUFBLE1BQUEsQ0FBQSxDQUFBLE9BQUEsT0FBQSxXQUFBLENBQUEsSUFBQSxlQUFBLENBQUEsQ0FBQSxFQUFBLENBQUEsRUFBQSxDQUFBLENBQUEsQ0FBQSxTQUFBLE1BQUEsQ0FBQSx5QkFBQSxHQUFBLE1BQUEsQ0FBQSxnQkFBQSxDQUFBLENBQUEsRUFBQSxNQUFBLENBQUEseUJBQUEsQ0FBQSxDQUFBLEtBQUEsT0FBQSxDQUFBLE1BQUEsQ0FBQSxDQUFBLEdBQUEsT0FBQSxXQUFBLENBQUEsSUFBQSxNQUFBLENBQUEsY0FBQSxDQUFBLENBQUEsRUFBQSxDQUFBLEVBQUEsTUFBQSxDQUFBLHdCQUFBLENBQUEsQ0FBQSxFQUFBLENBQUEsaUJBQUEsQ0FBQTtBQUFBLFNBQUEsZ0JBQUEsQ0FBQSxFQUFBLENBQUEsRUFBQSxDQUFBLFlBQUEsQ0FBQSxHQUFBLGNBQUEsQ0FBQSxDQUFBLE1BQUEsQ0FBQSxHQUFBLE1BQUEsQ0FBQSxjQUFBLENBQUEsQ0FBQSxFQUFBLENBQUEsSUFBQSxLQUFBLEVBQUEsQ0FBQSxFQUFBLFVBQUEsTUFBQSxZQUFBLE1BQUEsUUFBQSxVQUFBLENBQUEsQ0FBQSxDQUFBLElBQUEsQ0FBQSxFQUFBLENBQUE7QUFBQSxTQUFBLGVBQUEsQ0FBQSxRQUFBLENBQUEsR0FBQSxZQUFBLENBQUEsQ0FBQSxnQ0FBQSxPQUFBLENBQUEsQ0FBQSxJQUFBLENBQUEsR0FBQSxDQUFBO0FBQUEsU0FBQSxhQUFBLENBQUEsRUFBQSxDQUFBLG9CQUFBLE9BQUEsQ0FBQSxDQUFBLDBCQUFBLENBQUEsS0FBQSxDQUFBLFNBQUEsQ0FBQSxXQUFBLENBQUEsRUFBQSxDQUFBLEVBQUEsQ0FBQSxHQUFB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QUFBLENBQUEsRUFBQSxDQUFBLE9BQUEsQ0FBQSxHQUFBLENBQUEsSUFBQSxNQUFBLENBQUEsd0JBQUEsQ0FBQSxDQUFBLEVBQUEsQ0FBQSxPQUFBLENBQUEsQ0FBQSxHQUFBLElBQUEsQ0FBQSxDQUFBLEdBQUEsSUFBQSxDQUFBLENBQUEsQ0FBQSxFQUFBLENBQUEsRUFBQSxDQUFBLElBQUEsQ0FBQSxDQUFBLENBQUEsSUFBQSxDQUFBLENBQUEsQ0FBQSxXQUFBLENBQUE7QUFBQSxTQUFBLG1CQUFBLENBQUEsUUFBQSxDQUFBLEdBQUEsZ0JBQUEsQ0FBQSxDQUFBLFVBQUEsQ0FBQSxLQUFBLENBQUEsR0FBQSxpQkFBQSxDQUFBLENBQUEsSUFBQSxDQUFBLElBQUEsMkJBQUEsQ0FBQSxDQUFBLEtBQUEsa0JBQUE7QUFBQSxTQUFBLG1CQUFBLGNBQUEsU0FBQTtBQUFBLFNBQUEsNEJBQUEsQ0FBQSxFQUFBLENBQUEsUUFBQSxDQUFBLDJCQUFBLENBQUEsU0FBQSxpQkFBQSxDQUFBLENBQUEsRUFBQSxDQUFBLE9BQUEsQ0FBQSxNQUFBLFFBQUEsQ0FBQSxJQUFBLENBQUEsQ0FBQSxFQUFBLEtBQUEsNkJBQUEsQ0FBQSxJQUFBLENBQUEsQ0FBQSxXQUFBLEtBQUEsQ0FBQSxHQUFBLENBQUEsQ0FBQSxXQUFBLENBQUEsSUFBQSxhQUFBLENBQUEsY0FBQSxDQUFBLEdBQUEsS0FBQSxDQUFBLElBQUEsQ0FBQSxDQUFBLG9CQUFBLENBQUEsK0NBQUEsSUFBQSxDQUFBLENBQUEsSUFBQSxpQkFBQSxDQUFBLENBQUEsRUFBQSxDQUFBO0FBQUEsU0FBQSxpQkFBQSxDQUFBLFFBQUEsQ0FBQSx5QkFBQSxNQUFBLElBQUEsQ0FBQSxDQUFBLE1BQUEsQ0FBQSxRQUFBLEtBQUEsQ0FBQSxvQkFBQSxLQUFBLENBQUEsT0FBQSxDQUFBLENBQUEsY0FBQSxDQUFBLElBQUEsQ0FBQSw0QkFBQSxNQUFBLE9BQUEsTUFBQSxDQUFBLFFBQUEsTUFBQSxDQUFBLCtCQUFBLENBQUEsY0FBQSxDQUFBLGFBQUEsQ0FBQSxFQUFBLENBQUEsT0FBQSxDQUFBLEdBQUEsQ0FBQSxDQUFBLElBQUEsQ0FBQSxDQUFBLEtBQUEsQ0FBQSxHQUFBLENBQUEsQ0FBQSxJQUFBLElBQUEsSUFBQSxHQUFBLENBQUEsQ0FBQSxJQUFBLENBQUEsQ0FBQSxDQUFBLEtBQUEsVUFBQSxDQUFBO0FBQUEsU0FBQSxrQkFBQSxDQUFBLEVBQUEsQ0FBQSxhQUFBLENBQUEsSUFBQSxDQUFBLEdBQUEsQ0FBQSxDQUFBLE1BQUEsTUFBQSxDQUFBLEdBQUEsQ0FBQSxDQUFBLE1BQUEsWUFBQSxDQUFBLE1BQUEsQ0FBQSxHQUFBLEtBQUEsQ0FBQSxDQUFBLEdBQUEsQ0FBQSxHQUFBLENBQUEsRUFBQSxDQUFBLElBQUEsQ0FBQSxDQUFBLENBQUEsSUFBQSxDQUFBLENBQUEsQ0FBQSxVQUFBLENBQUE7QUFBQSxTQUFBLFFBQUEsQ0FBQSxFQUFBLENBQUEsUUFBQSxDQUFBLEdBQUEsTUFBQSxDQUFBLElBQUEsQ0FBQSxDQUFBLE9BQUEsTUFBQSxDQUFBLHFCQUFBLFFBQUEsQ0FBQSxHQUFBLE1BQUEsQ0FBQSxxQkFBQSxDQUFBLENBQUEsR0FBQSxDQUFBLEtBQUEsQ0FBQSxHQUFBLENBQUEsQ0FBQSxNQUFBLFdBQUEsQ0FBQSxXQUFBLE1BQUEsQ0FBQSx3QkFBQSxDQUFBLENBQUEsRUFBQSxDQUFBLEVBQUEsVUFBQSxPQUFBLENBQUEsQ0FBQSxJQUFBLENBQUEsS0FBQSxDQUFBLENBQUEsRUFBQSxDQUFBLFlBQUEsQ0FBQTtBQUFBLFNBQUEsY0FBQSxDQUFBLGFBQUEsQ0FBQSxNQUFBLENBQUEsR0FBQSxTQUFBLENBQUEsTUFBQSxFQUFBLENBQUEsVUFBQSxDQUFBLFdBQUEsU0FBQSxDQUFBLENBQUEsSUFBQSxTQUFBLENBQUEsQ0FBQSxRQUFBLENBQUEsT0FBQSxPQUFBLENBQUEsTUFBQSxDQUFBLENBQUEsT0FBQSxPQUFBLFdBQUEsQ0FBQSxJQUFBLGVBQUEsQ0FBQSxDQUFBLEVBQUEsQ0FBQSxFQUFBLENBQUEsQ0FBQSxDQUFBLFNBQUEsTUFBQSxDQUFBLHlCQUFBLEdBQUEsTUFBQSxDQUFBLGdCQUFBLENBQUEsQ0FBQSxFQUFBLE1BQUEsQ0FBQSx5QkFBQSxDQUFBLENBQUEsS0FBQSxPQUFBLENBQUEsTUFBQSxDQUFBLENBQUEsR0FBQSxPQUFBLFdBQUEsQ0FBQSxJQUFBLE1BQUEsQ0FBQSxjQUFBLENBQUEsQ0FBQSxFQUFBLENBQUEsRUFBQSxNQUFBLENBQUEsd0JBQUEsQ0FBQSxDQUFBLEVBQUEsQ0FBQSxpQkFBQSxDQUFBO0FBQUEsU0FBQSxnQkFBQSxDQUFBLEVBQUEsQ0FBQSxFQUFBLENBQUEsWUFBQSxDQUFBLEdBQUEsY0FBQSxDQUFBLENBQUEsTUFBQSxDQUFBLEdBQUEsTUFBQSxDQUFBLGNBQUEsQ0FBQSxDQUFBLEVBQUEsQ0FBQSxJQUFBLEtBQUEsRUFBQSxDQUFBLEVBQUEsVUFBQSxNQUFBLFlBQUEsTUFBQSxRQUFBLFVBQUEsQ0FBQSxDQUFBLENBQUEsSUFBQSxDQUFBLEVBQUEsQ0FBQTtBQUFBLFNBQUEsZ0JBQUEsQ0FBQSxFQUFBLENBQUEsWUFBQSxhQUFBLENBQUEsSUFBQSxDQUFBLENBQUEsQ0FBQSxTQUFBLEVBQUEsQ0FBQSxhQUFBLFNBQUE7QUFBQSxTQUFBLGtCQUFBLENBQUEsRUFBQSxDQUFBLGFBQUEsQ0FBQSxNQUFBLENBQUEsR0FBQSxDQUFBLENBQUEsTUFBQSxFQUFBLENBQUEsVUFBQSxDQUFBLEdBQUEsQ0FBQSxDQUFBLENBQUEsR0FBQSxDQUFBLENBQUEsVUFBQSxHQUFBLENBQUEsQ0FBQSxVQUFBLFFBQUEsQ0FBQSxDQUFBLFlBQUEsa0JBQUEsQ0FBQSxLQUFBLENBQUEsQ0FBQSxRQUFBLFFBQUEsTUFBQSxDQUFBLGNBQUEsQ0FBQSxDQUFBLEVBQUEsY0FBQSxDQUFBLENBQUEsQ0FBQSxHQUFBLEdBQUEsQ0FBQTtBQUFBLFNBQUEsYUFBQSxDQUFBLEVBQUEsQ0FBQSxFQUFBLENBQUEsV0FBQSxDQUFBLElBQUEsaUJBQUEsQ0FBQSxDQUFBLENBQUEsU0FBQSxFQUFBLENBQUEsR0FBQSxDQUFBLElBQUEsaUJBQUEsQ0FBQSxDQUFBLEVBQUEsQ0FBQSxHQUFBLE1BQUEsQ0FBQSxjQUFBLENBQUEsQ0FBQSxpQkFBQSxRQUFBLFNBQUEsQ0FBQTtBQUFBLFNBQUEsZUFBQSxDQUFBLFFBQUEsQ0FBQSxHQUFBLFlBQUEsQ0FBQSxDQUFBLGdDQUFBLE9BQUEsQ0FBQSxDQUFBLElBQUEsQ0FBQSxHQUFBLENBQUE7QUFBQSxTQUFBLGFBQUEsQ0FBQSxFQUFBLENBQUEsb0JBQUEsT0FBQSxDQUFBLENBQUEsMEJBQUEsQ0FBQSxLQUFBLENBQUEsU0FBQSxDQUFBLFdBQUEsQ0FBQSxFQUFBLENBQUEsRUFBQSxDQUFBLEdBQUEsWUFBQSxDQUFBLElBQUEsRUFBQSxDQUFBLHlCQUFBLE1BQUEsYUFBQSxDQUFBLEdBQUEsQ0FBQSxDQUFBLE1BQUEsQ0FBQSxXQUFBLElBQUEsQ0FBQSxHQUFBLENBQUEsVUFBQSxDQUFBLFVBQUEsQ0FBQSwwQkFBQSxDQUFBLGdCQUFBLENBQUEsS0FBQSxDQUFBLEdBQUEsQ0FBQSxDQUFBLE9BQUEsR0FBQSxDQUFBLENBQUEsUUFBQSxtQkFBQSxPQUFBLENBQUEsQ0FBQSxHQUFBLENBQUEsR0FBQSxDQUFBLENBQUEsSUFBQSxDQUFBLENBQUEsRUFBQSxDQUFBLEVBQUEsQ0FBQSxpQkFBQSxDQUFBLENBQUEsSUFBQSxDQUFBLENBQUEsRUFBQSxDQUFBLDJCQUFBLENBQUEsS0FBQSxDQUFBLFVBQUEsQ0FBQSxZQUFBLFNBQUEsQ0FBQSxDQUFBO0FBQUEsU0FBQSxXQUFBLENBQUEsRUFBQSxDQUFBLEVBQUEsQ0FBQSxXQUFBLENBQUEsR0FBQSxlQUFBLENBQUEsQ0FBQSxHQUFBLDBCQUFBLENBQUEsQ0FBQSxFQUFBLHlCQUFBLEtBQUEsT0FBQSxDQUFBLFNBQUEsQ0FBQSxDQUFBLEVBQUEsQ0FBQSxRQUFBLGVBQUEsQ0FBQSxDQUFBLEVBQUEsV0FBQSxJQUFBLENBQUEsQ0FBQSxLQUFBLENBQUEsQ0FBQSxFQUFBLENBQUE7QUFBQSxTQUFBLDJCQUFBLENBQUEsRUFBQSxDQUFBLFFBQUEsQ0FBQSxpQkFBQSxPQUFBLENBQUEsQ0FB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QSxPQUFBLGNBQUEsQ0FBQSxJQUFBLENBQUEsQ0FBQSxFQUFBLENBQUEsT0FBQSxDQUFBLEdBQUEsQ0FBQSxJQUFBLE1BQUEsQ0FBQSx3QkFBQSxDQUFBLENBQUEsRUFBQSxDQUFBLE9BQUEsQ0FBQSxDQUFBLEdBQUEsSUFBQSxDQUFBLENBQUEsR0FBQSxJQUFBLENBQUEsQ0FBQSxDQUFBLEVBQUEsQ0FBQSxFQUFBLENBQUEsSUFBQSxDQUFBLENBQUEsQ0FBQSxJQUFBLENBQUEsQ0FBQSxDQUFBLFdBQUEsQ0FBQTtBQUFBLFNBQUEsbUJBQUEsQ0FBQSxRQUFBLENBQUEsR0FBQSxnQkFBQSxDQUFBLENBQUEsVUFBQSxDQUFBLEtBQUEsQ0FBQSxHQUFBLGlCQUFBLENBQUEsQ0FBQSxJQUFBLENBQUEsSUFBQSwyQkFBQSxDQUFBLENBQUEsS0FBQSxrQkFBQTtBQUFBLFNBQUEsbUJBQUEsY0FBQSxTQUFBO0FBQUEsU0FBQSw0QkFBQSxDQUFBLEVBQUEsQ0FBQSxRQUFBLENBQUEsMkJBQUEsQ0FBQSxTQUFBLGlCQUFBLENBQUEsQ0FBQSxFQUFBLENBQUEsT0FBQSxDQUFBLE1BQUEsUUFBQSxDQUFBLElBQUEsQ0FBQSxDQUFBLEVBQUEsS0FBQSw2QkFBQSxDQUFBLElBQUEsQ0FBQSxDQUFBLFdBQUEsS0FBQSxDQUFBLEdBQUEsQ0FBQSxDQUFBLFdBQUEsQ0FBQSxJQUFBLGFBQUEsQ0FBQSxjQUFBLENBQUEsR0FBQSxLQUFBLENBQUEsSUFBQSxDQUFBLENBQUEsb0JBQUEsQ0FBQSwrQ0FBQSxJQUFBLENBQUEsQ0FBQSxJQUFBLGlCQUFBLENBQUEsQ0FBQSxFQUFBLENBQUE7QUFBQSxTQUFBLGlCQUFBLENBQUEsUUFBQSxDQUFBLHlCQUFBLE1BQUEsSUFBQSxDQUFBLENBQUEsTUFBQSxDQUFBLFFBQUEsS0FBQSxDQUFBLG9CQUFBLEtBQUEsQ0FBQSxPQUFBLENBQUEsQ0FBQSxjQUFBLENBQUEsSUFBQSxDQUFBLDRCQUFBLE1BQUEsT0FBQSxNQUFBLENBQUEsUUFBQSxNQUFBLENBQUEsK0JBQUEsQ0FBQSxjQUFBLENBQUEsYUFBQSxDQUFBLEVBQUEsQ0FBQSxPQUFBLENBQUEsR0FBQSxDQUFBLENBQUEsSUFBQSxDQUFBLENBQUEsS0FBQSxDQUFBLEdBQUEsQ0FBQSxDQUFBLElBQUEsSUFBQSxJQUFBLEdBQUEsQ0FBQSxDQUFBLElBQUEsQ0FBQSxDQUFBLENBQUEsS0FBQSxVQUFBLENBQUE7QUFBQSxTQUFBLGtCQUFBLENBQUEsRUFBQSxDQUFBLGFBQUEsQ0FBQSxJQUFBLENBQUEsR0FBQSxDQUFBLENBQUEsTUFBQSxNQUFBLENBQUEsR0FBQSxDQUFBLENBQUEsTUFBQSxZQUFBLENBQUEsTUFBQSxDQUFBLEdBQUEsS0FBQSxDQUFBLENBQUEsR0FBQSxDQUFBLEdBQUEsQ0FBQSxFQUFBLENBQUEsSUFBQSxDQUFBLENBQUEsQ0FBQSxJQUFBLENBQUEsQ0FBQSxDQUFBLFVBQUEsQ0FBQTtBQUFBLFNBQUEsUUFBQSxDQUFBLEVBQUEsQ0FBQSxRQUFBLENBQUEsR0FBQSxNQUFBLENBQUEsSUFBQSxDQUFBLENBQUEsT0FBQSxNQUFBLENBQUEscUJBQUEsUUFBQSxDQUFBLEdBQUEsTUFBQSxDQUFBLHFCQUFBLENBQUEsQ0FBQSxHQUFBLENBQUEsS0FBQSxDQUFBLEdBQUEsQ0FBQSxDQUFBLE1BQUEsV0FBQSxDQUFBLFdBQUEsTUFBQSxDQUFBLHdCQUFBLENBQUEsQ0FBQSxFQUFBLENBQUEsRUFBQSxVQUFBLE9BQUEsQ0FBQSxDQUFBLElBQUEsQ0FBQSxLQUFBLENBQUEsQ0FBQSxFQUFBLENBQUEsWUFBQSxDQUFBO0FBQUEsU0FBQSxjQUFBLENBQUEsYUFBQSxDQUFBLE1BQUEsQ0FBQSxHQUFBLFNBQUEsQ0FBQSxNQUFBLEVBQUEsQ0FBQSxVQUFBLENBQUEsV0FBQSxTQUFBLENBQUEsQ0FBQSxJQUFBLFNBQUEsQ0FBQSxDQUFBLFFBQUEsQ0FBQSxPQUFBLE9BQUEsQ0FBQSxNQUFBLENBQUEsQ0FBQSxPQUFBLE9BQUEsV0FBQSxDQUFBLElBQUEsZUFBQSxDQUFBLENBQUEsRUFBQSxDQUFBLEVBQUEsQ0FBQSxDQUFBLENBQUEsU0FBQSxNQUFBLENBQUEseUJBQUEsR0FBQSxNQUFBLENBQUEsZ0JBQUEsQ0FBQSxDQUFBLEVBQUEsTUFBQSxDQUFBLHlCQUFBLENBQUEsQ0FBQSxLQUFBLE9BQUEsQ0FBQSxNQUFBLENBQUEsQ0FBQSxHQUFBLE9BQUEsV0FBQSxDQUFBLElBQUEsTUFBQSxDQUFBLGNBQUEsQ0FBQSxDQUFBLEVBQUEsQ0FBQSxFQUFBLE1BQUEsQ0FBQSx3QkFBQSxDQUFBLENBQUEsRUFBQSxDQUFBLGlCQUFBLENBQUE7QUFBQSxTQUFBLGdCQUFBLENBQUEsRUFBQSxDQUFBLEVBQUEsQ0FBQSxZQUFBLENBQUEsR0FBQSxjQUFBLENBQUEsQ0FBQSxNQUFBLENBQUEsR0FBQSxNQUFBLENBQUEsY0FBQSxDQUFBLENBQUEsRUFBQSxDQUFBLElBQUEsS0FBQSxFQUFBLENBQUEsRUFBQSxVQUFBLE1BQUEsWUFBQSxNQUFBLFFBQUEsVUFBQSxDQUFBLENBQUEsQ0FBQSxJQUFBLENBQUEsRUFBQSxDQUFBO0FBQUEsU0FBQSxnQkFBQSxDQUFBLEVBQUEsQ0FBQSxZQUFBLGFBQUEsQ0FBQSxJQUFBLENBQUEsQ0FBQSxDQUFBLFNBQUEsRUFBQSxDQUFBLGFBQUEsU0FBQTtBQUFBLFNBQUEsa0JBQUEsQ0FBQSxFQUFBLENBQUEsYUFBQSxDQUFBLE1BQUEsQ0FBQSxHQUFBLENBQUEsQ0FBQSxNQUFBLEVBQUEsQ0FBQSxVQUFBLENBQUEsR0FBQSxDQUFBLENBQUEsQ0FBQSxHQUFBLENBQUEsQ0FBQSxVQUFBLEdBQUEsQ0FBQSxDQUFBLFVBQUEsUUFBQSxDQUFBLENBQUEsWUFBQSxrQkFBQSxDQUFBLEtBQUEsQ0FBQSxDQUFBLFFBQUEsUUFBQSxNQUFBLENBQUEsY0FBQSxDQUFBLENBQUEsRUFBQSxjQUFBLENBQUEsQ0FBQSxDQUFBLEdBQUEsR0FBQSxDQUFBO0FBQUEsU0FBQSxhQUFBLENBQUEsRUFBQSxDQUFBLEVBQUEsQ0FBQSxXQUFBLENBQUEsSUFBQSxpQkFBQSxDQUFBLENBQUEsQ0FBQSxTQUFBLEVBQUEsQ0FBQSxHQUFBLENBQUEsSUFBQSxpQkFBQSxDQUFBLENBQUEsRUFBQSxDQUFBLEdBQUEsTUFBQSxDQUFBLGNBQUEsQ0FBQSxDQUFBLGlCQUFBLFFBQUEsU0FBQSxDQUFBO0FBQUEsU0FBQSxlQUFBLENBQUEsUUFBQSxDQUFBLEdBQUEsWUFBQSxDQUFBLENBQUEsZ0NBQUEsT0FBQSxDQUFBLENBQUEsSUFBQSxDQUFBLEdBQUEsQ0FBQTtBQUFBLFNBQUEsYUFBQSxDQUFBLEVBQUEsQ0FBQSxvQkFBQSxPQUFBLENBQUEsQ0FBQSwwQkFBQSxDQUFBLEtBQUEsQ0FBQSxTQUFBLENBQUEsV0FBQSxDQUFBLEVBQUEsQ0FBQSxFQUFBLENBQUEsR0FBQSxZQUFBLENBQUEsSUFBQSxFQUFBLENBQUEseUJBQUEsTUFBQSxhQUFBLENBQUEsR0FBQSxDQUFBLENBQUEsTUFBQSxDQUFBLFdBQUEsSUFBQSxDQUFBLEdBQUEsQ0FBQSxVQUFBLENBQUEsVUFBQSxDQUFBLDBCQUFBLENBQUEsZ0JBQUEsQ0FBQSxLQUFBLENBQUEsR0FBQSxDQUFBLENBQUEsT0FBQSxHQUFBLENBQUEsQ0FBQSxRQUFBLG1CQUFBLE9BQUEsQ0FBQSxDQUFBLEdBQUEsQ0FBQSxHQUFBLENBQUEsQ0FBQSxJQUFBLENBQUEsQ0FBQSxFQUFBLENBQUEsRUFBQSxDQUFBLGlCQUFBLENBQUEsQ0FBQSxJQUFBLENBQUEsQ0FBQSxFQUFBLENBQUEsMkJBQUEsQ0FBQSxLQUFBLENBQUEsVUFBQSxDQUFBLFlBQUEsU0FBQSxDQUFBLENBQUE7QUFBQSxTQUFBLFdBQUEsQ0FBQSxFQUFBLENBQUEsRUFBQSxDQUFBLFdBQUEsQ0FBQSxHQUFBLGVBQUEsQ0FBQSxDQUFBLEdBQUEsMEJBQUEsQ0FBQSxDQUFBLEVBQUEseUJBQUEsS0FBQSxPQUFBLENBQUEsU0FBQSxDQUFBLENBQUEsRUFBQSxDQUFBLFFBQUEsZUFBQSxDQUFBLENBQUEsRUFBQSxXQUFBLElBQUEsQ0FBQSxDQUFBLEtBQUEsQ0FBQSxDQUFBLEVBQUEsQ0FBQTtBQUFBLFNBQUEsMkJBQUEsQ0FBQSxFQUFBLENBQUEsUUFBQSxDQUFBLGlCQUFBLE9BQUEsQ0FBQSxDQUFBLDBCQUFBLENBQUEsVUFBQSxDQUFBLGlCQUFBLENBQUEsWUFBQSxTQUFBLHFFQUFBLHNCQUFBLENBQUEsQ0FBQTtBQUFBLFNBQUEsdUJBQUEsQ0FBQSxtQkFBQSxDQUFBLFlBQUEsY0FBQSxzRUFBQSxDQUFBO0FBQUEsU0FBQSwwQkFBQSxjQUFBLENBQUEsSUFBQSxPQUFBLENBQUEsU0FBQSxDQUFBLE9BQUEsQ0FBQSxJQUFBLENBQUEsT0FBQSxDQUFBLFNBQUEsQ0FBQSxPQUFBLGlDQUFBLENBQUEsYUFBQSx5QkFBQSxZQUFBLDBCQUFBLGFBQUEsQ0FBQTtBQUFBLFNBQUEsZ0JBQUEsQ0FBQSxXQUFBLGVBQUEsR0FBQSxNQUFBLENBQUEsY0FBQSxHQUFBLE1BQUEsQ0FBQSxjQUFBLENBQUEsSUFBQSxlQUFBLENBQUEsV0FBQSxDQUFBLENBQUEsU0FBQSxJQUFBLE1BQUEsQ0FBQSxjQUFBLENBQUEsQ0FBQSxNQUFBLGVBQUEsQ0FBQSxDQUFBO0FBQUEsU0FBQSxVQUFBLENBQUEsRUFBQSxDQUFBLDZCQUFBLENBQUEsYUFBQSxDQUFBLFlBQUEsU0FBQSx3REFBQSxDQUFBLENBQUEsU0FBQSxHQUFBLE1BQUEsQ0FBQSxNQUFBLENBQUEsQ0FBQSxJQUFBLENBQUEsQ0FBQSxTQUFBLElBQUEsV0FBQSxJQUFBLEtBQUEsRUFBQSxDQUFBLEVBQUEsUUFBQSxNQUFBLFlBQUEsV0FBQSxNQUFBLENBQUEsY0FBQSxDQUFBLENBQUEsaUJBQUEsUUFBQSxTQUFBLENBQUEsSUFBQSxlQUFBLENBQUEsQ0FBQSxFQUFBLENBQUE7QUFBQSxTQUFBLGdCQUFBLENBQUEsRUFBQSxDQUFBLFdBQUEsZUFBQSxHQUFBLE1BQUEsQ0FBQSxjQUFBLEdBQUEsTUFBQSxDQUFBLGNBQUEsQ0FBQSxJQUFBLGVBQUEsQ0FBQSxFQUFBLENBQUEsV0FBQSxDQUFBLENBQUEsU0FBQSxHQUFBLENBQUEsRUFBQSxDQUFBLEtBQUEsZUFBQSxDQUFBLENBQUEsRUFBQSxDQUFBO0FBRTdELElBQVEsRUFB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QyxPQUFPLEtBQUs7SUFDaEI7SUFFQSxPQUFPLElBQUksQ0FBQyxJQUFJLENBQUMsSUFBSSxDQUFDLEdBQUcsQ0FBQyxDQUFDO0VBQy9CLENBQUMsQ0FBQztBQUNOLENBQUM7O0FBRUQ7QUFDQTtBQUNBO0FBQ0E7QUFDQTtBQUNPLElBQU0sVUFBVSxHQUFBLE9BQUEsQ0FBQSxVQUFBLEdBQUcsU0FBYixVQUFVLENBQUcsR0FBRztFQUFBLE9BQUksUUFBUSxDQUFDLEdBQUcsRUFBRSxJQUFJLENBQUM7QUFBQTs7QUFFcEQ7QUFDQTtBQUNBO0FBQ0E7QUFDQTtBQUNBO0FBQ08sSUFBTSxRQUFRLEdBQUEsT0FBQSxDQUFBLFFBQUEsR0FBRyxTQUFYLFFBQVEsQ0FBSSxJQUFJLEVBQUUsSUFBSSxFQUFLO0VBQ3BDLElBQUksT0FBTyxHQUFHLElBQUk7RUFFbEIsT0FBTyxZQUFZO0lBQ2YsSUFBTSxPQUFPLEdBQUcsSUFBSTtJQUNwQixJQUFNLElBQUksR0FBRyxTQUFTO0lBRXRCLElBQU0sS0FBSyxHQUFHLFNBQVIsS0FBSyxDQUFBLEVBQVM7TUFDaEIsSUFBSSxDQUFDLEtBQUssQ0FBQyxPQUFPLEVBQUUsSUFBSSxDQUFDO0lBQzdCLENBQUM7SUFFRCxZQUFZLENBQUMsT0FBTyxDQUFDO0lBQ3JCLE9BQU8sR0FBRyxVQUFVLENBQUMsS0FBSyxFQUFFLElBQUksQ0FBQztFQUNyQyxDQUFDO0FBQ0wsQ0FBQyIsImZpbGUiOiJnZW5lcmF0ZWQuanMiLCJzb3VyY2VSb290IjoiIiwic291cmNlc0NvbnRlbnQiOlsiKGZ1bmN0aW9uKCl7ZnVuY3Rpb24gcihlLG4sdCl7ZnVuY3Rpb24gbyhpLGYpe2lmKCFuW2ldKXtpZighZVtpXSl7dmFyIGM9XCJmdW5jdGlvblwiPT10eXBlb2YgcmVxdWlyZSYmcmVxdWlyZTtpZighZiYmYylyZXR1cm4gYyhpLCEwKTtpZih1KXJldHVybiB1KGksITApO3ZhciBhPW5ldyBFcnJvcihcIkNhbm5vdCBmaW5kIG1vZHVsZSAnXCIraStcIidcIik7dGhyb3cgYS5jb2RlPVwiTU9EVUxFX05PVF9GT1VORFwiLGF9dmFyIHA9bltpXT17ZXhwb3J0czp7fX07ZVtpXVswXS5jYWxsKHAuZXhwb3J0cyxmdW5jdGlvbihyKXt2YXIgbj1lW2ldWzFdW3JdO3JldHVybiBvKG58fHIpfSxwLHAuZXhwb3J0cyxyLGUsbix0KX1yZXR1cm4gbltpXS5leHBvcnRzfWZvcih2YXIgdT1cImZ1bmN0aW9uXCI9PXR5cGVvZiByZXF1aXJlJiZyZXF1aXJlLGk9MDtpPHQubGVuZ3RoO2krKylvKHRbaV0pO3JldHVybiBvfXJldHVybiByfSkoKSIsImltcG9ydCB7IFNob3J0Y29kZUF0dHMgfSBmcm9tICcuLi9jb21wb25lbnRzL1Nob3J0Y29kZUF0dHMnO1xuXG5jb25zdCB7IF9fIH0gPSB3cC5pMThuO1xuY29uc3QgeyByZWdpc3RlckJsb2NrVHlwZSB9ID0gd3AuYmxvY2tzO1xuY29uc3QgeyBJbnNwZWN0b3JDb250cm9scyB9ID0gd3AuYmxvY2tFZGl0b3I7XG5jb25zdCB7IEZyYWdtZW50IH0gPSB3cC5lbGVtZW50O1xuY29uc3QgeyBEaXNhYmxlZCwgUGFuZWxCb2R5IH0gPSB3cC5jb21wb25lbnRzO1xuY29uc3QgeyBzZXJ2ZXJTaWRlUmVuZGVyOiBTZXJ2ZXJTaWRlUmVuZGVyIH0gPSB3cDtcblxucmVnaXN0ZXJCbG9ja1R5cGUoICdtYXN2aWRlb3MvdHYtc2hvd3MnLCB7XG4gICAgdGl0bGU6IF9fKCdUViBTaG93cyBCbG9jaycsICdtYXN2aWRlb3MnKSxcblxuICAgIGljb246ICd3ZWxjb21lLXZpZXctc2l0ZScsXG5cbiAgICBjYXRlZ29yeTogJ21hc3ZpZGVvcy1ibG9ja3MnLFxuXG4gICAgZWRpdDogKCAoIHByb3BzICkgPT4ge1xuICAgICAgICBjb25zdCB7IGF0dHJpYnV0ZXMsIGNsYXNzTmFtZSwgc2V0QXR0cmlidXRlcyB9ID0gcHJvcHM7XG5cbiAgICAgICAgY29uc3Qgb25DaGFuZ2VTaG9ydGNvZGVBdHRzID0gbmV3U2hvcnRjb2RlQXR0cyA9PiB7XG4gICAgICAgICAgICBzZXRBdHRyaWJ1dGVzKCB7IC4uLm5ld1Nob3J0Y29kZUF0dHMgfSApO1xuICAgICAgICB9O1xuXG4gICAgICAgIHJldHVybiAoXG4gICAgICAgICAgICA8RnJhZ21lbnQ+XG4gICAgICAgICAgICAgICAgPEluc3BlY3RvckNvbnRyb2xzPlxuICAgICAgICAgICAgICAgICAgICA8UGFuZWxCb2R5XG4gICAgICAgICAgICAgICAgICAgICAgICB0aXRsZT17X18oJ1RWIFNob3dzIEF0dHJpYnV0ZXMnLCAnbWFzdmlkZW9zJyl9XG4gICAgICAgICAgICAgICAgICAgICAgICBpbml0aWFsT3Blbj17IHRydWUgfVxuICAgICAgICAgICAgICAgICAgICA+XG4gICAgICAgICAgICAgICAgICAgICAgICA8U2hvcnRjb2RlQXR0c1xuICAgICAgICAgICAgICAgICAgICAgICAgICAgIHBvc3RUeXBlID0gJ3R2X3Nob3cnXG4gICAgICAgICAgICAgICAgICAgICAgICAgICAgY2F0VGF4b25vbXkgPSAndHZfc2hvd19nZW5yZSdcbiAgICAgICAgICAgICAgICAgICAgICAgICAgICB0YWdUYXhvbm9teSA9ICd0dl9zaG93X3RhZydcbiAgICAgICAgICAgICAgICAgICAgICAgICAgICBhdHRyaWJ1dGVzID0geyB7IC4uLmF0dHJpYnV0ZXMgfSB9XG4gICAgICAgICAgICAgICAgICAgICAgICAgICAgdXBkYXRlU2hvcnRjb2RlQXR0cyA9IHsgb25DaGFuZ2VTaG9ydGNvZGVBdHRzIH1cbiAgICAgICAgICAgICAgICAgICAgICAgIC8+XG4gICAgICAgICAgICAgICAgICAgIDwvUGFuZWxCb2R5PlxuICAgICAgICAgICAgICAgIDwvSW5zcGVjdG9yQ29udHJvbHM+XG4gICAgICAgICAgICAgICAgPERpc2FibGVkPlxuICAgICAgICAgICAgICAgICAgICA8U2VydmVyU2lkZVJlbmRlclxuICAgICAgICAgICAgICAgICAgICAgICAgYmxvY2sgPSBcIm1hc3ZpZGVvcy90di1zaG93c1wiXG4gICAgICAgICAgICAgICAgICAgICAgICBhdHRyaWJ1dGVzID0geyBhdHRyaWJ1dGVzIH1cbiAgICAgICAgICAgICAgICAgICAgLz5cbiAgICAgICAgICAgICAgICA8L0Rpc2FibGVkPlxuICAgICAgICAgICAgPC9GcmFnbWVudD5cbiAgICAgICAgKTtcbiAgICB9ICksXG5cbiAgICBzYXZlKCkge1xuICAgICAgICAvLyBSZW5kZXJpbmcgaW4gUEhQXG4gICAgICAgIHJldHVybiBudWxsO1xuICAgIH0sXG59ICk7IiwiXG4vKipcbiAqIEl0ZW0gQ29tcG9uZW50LlxuICpcbiAqIEBwYXJhbSB7c3RyaW5nfSBpdGVtVGl0bGUgLSBDdXJyZW50IGl0ZW0gdGl0bGUuXG4gKiBAcGFyYW0ge2Z1bmN0aW9ufSBjbGlja0hhbmRsZXIgLSB0aGlzIGlzIHRoZSBoYW5kbGluZyBmdW5jdGlvbiBmb3IgdGhlIGFkZC9yZW1vdmUgZnVuY3Rpb25cbiAqIEBwYXJhbSB7SW50ZWdlcn0gaXRlbUlkIC0gQ3VycmVudCBpdGVtIElEXG4gKiBAcGFyYW0gaWNvblxuICogQHJldHVybnMgeyp9IEl0ZW0gSFRNTC5cbiAqL1xuZXhwb3J0IGNvbnN0IEl0ZW0gPSAoeyB0aXRsZTogeyByZW5kZXJlZDogaXRlbVRpdGxlIH0gPSB7fSwgbmFtZSwgY2xpY2tIYW5kbGVyLCBpZDogaXRlbUlkLCBpY29uIH0pID0+IChcbiAgICA8YXJ0aWNsZSBjbGFzc05hbWU9XCJpdGVtXCI+XG4gICAgICAgIDxkaXYgY2xhc3NOYW1lPVwiaXRlbS1ib2R5XCI+XG4gICAgICAgICAgICA8aDMgY2xhc3NOYW1lPVwiaXRlbS10aXRsZVwiPntpdGVtVGl0bGV9e25hbWV9PC9oMz5cbiAgICAgICAgPC9kaXY+XG4gICAgICAgIDxidXR0b24gb25DbGljaz17KCkgPT4gY2xpY2tIYW5kbGVyKGl0ZW1JZCl9PntpY29ufTwvYnV0dG9uPlxuICAgIDwvYXJ0aWNsZT5cbik7IiwiaW1wb3J0IHsgSXRlbSB9IGZyb20gJy4vSXRlbSc7XG5cbmNvbnN0IHsgX18gfSA9IHdwLmkxOG47XG5cbi8qKlxuICogSXRlbUxpc3QgQ29tcG9uZW50XG4gKiBAcGFyYW0gb2JqZWN0IHByb3BzIC0gQ29tcG9uZW50IHByb3BzLlxuICogQHJldHVybnMgeyp9XG4gKiBAY29uc3RydWN0b3JcbiAqL1xuZXhwb3J0IGNvbnN0IEl0ZW1MaXN0ID0gcHJvcHMgPT4ge1xuICAgIGNvbnN0IHsgZmlsdGVyZWQgPSBmYWxzZSwgbG9hZGluZyA9IGZhbHNlLCBpdGVtcyA9IFtdLCBhY3Rpb24gPSAoKSA9PiB7fSwgaWNvbiA9IG51bGwgfSA9IHByb3BzO1xuXG4gICAgaWYgKGxvYWRpbmcpIHtcbiAgICAgICAgcmV0dXJuIDxwIGNsYXNzTmFtZT1cImxvYWRpbmctaXRlbXNcIj57X18oJ0xvYWRpbmcgLi4uJywgJ21hc3ZpZGVvcycpfTwvcD47XG4gICAgfVxuXG4gICAgaWYgKGZpbHRlcmVkICYmIGl0ZW1zLmxlbmd0aCA8IDEpIHtcbiAgICAgICAgcmV0dXJuIChcbiAgICAgICAgICAgIDxkaXYgY2xhc3NOYW1lPVwiaXRlbS1saXN0XCI+XG4gICAgICAgICAgICAgICAgPHA+e19fKCdZb3VyIHF1ZXJ5IHlpZWxkZWQgbm8gcmVzdWx0cywgcGxlYXNlIHRyeSBhZ2Fpbi4nLCAnbWFzdmlkZW9zJyl9PC9wPlxuICAgICAgICAgICAgPC9kaXY+XG4gICAgICAgICk7XG4gICAgfVxuXG4gICAgaWYgKCAhIGl0ZW1zIHx8IGl0ZW1zLmxlbmd0aCA8IDEgKSB7XG4gICAgICAgIHJldHVybiA8cCBjbGFzc05hbWU9XCJuby1pdGVtc1wiPntfXygnTm90IGZvdW5kLicsICdtYXN2aWRlb3MnKX08L3A+XG4gICAgfVxuXG4gICAgcmV0dXJuIChcbiAgICAgICAgPGRpdiBjbGFzc05hbWU9XCJpdGVtLWxpc3RcIj5cbiAgICAgICAgICAgIHtpdGVtcy5tYXAoKGl0ZW0pID0+IDxJdGVtIGtleT17aXRlbS5pZH0gey4uLml0ZW19IGNsaWNrSGFuZGxlcj17YWN0aW9ufSBpY29uPXtpY29ufSAvPil9XG4gICAgICAgIDwvZGl2PlxuICAgICk7XG59OyIsImltcG9ydCB7IEl0ZW1MaXN0IH0gZnJvbSAnLi9JdGVtTGlzdCc7XG5pbXBvcnQgKiBhcyBhcGkgZnJvbSAnLi4vdXRpbHMvYXBpJztcbmltcG9ydCB7IHVuaXF1ZUJ5SWQsIGRlYm91bmNlIH0gZnJvbSAnLi4vdXRpbHMvdXNlZnVsLWZ1bmNzJztcblxuY29uc3QgeyBfXyB9ID0gd3AuaTE4bjtcbmNvbnN0IHsgSWNvbiB9ID0gd3AuY29tcG9uZW50cztcbmNvbnN0IHsgQ29tcG9uZW50IH0gPSB3cC5lbGVtZW50O1xuXG4vKipcbiAqIFBvc3RTZWxlY3RvciBDb21wb25lbnRcbiAqL1xuZXhwb3J0IGNsYXNzIFBvc3RTZWxlY3RvciBleHRlbmRzIENvbXBvbmVudCB7XG4gICAgLyoqXG4gICAgICogQ29uc3RydWN0b3IgZm9yIFBvc3RTZWxlY3RvciBDb21wb25lbnQuXG4gICAgICogU2V0cyB1cCBzdGF0ZSwgYW5kIGNyZWF0ZXMgYmluZGluZ3MgZm9yIGZ1bmN0aW9ucy5cbiAgICAgKiBAcGFyYW0gb2JqZWN0IHByb3BzIC0gY3VycmVudCBjb21wb25lbnQgcHJvcGVydGllcy5cbiAgICAgKi9cbiAgICBjb25zdHJ1Y3Rvcihwcm9wcykge1xuICAgICAgICBzdXBlciguLi5hcmd1bWVudHMpO1xuICAgICAgICB0aGlzLnByb3BzID0gcHJvcHM7XG5cbiAgICAgICAgdGhpcy5zdGF0ZSA9IHtcbiAgICAgICAgICAgIHBvc3RzOiBbXSxcbiAgICAgICAgICAgIGxvYWRpbmc6IGZhbHNlLFxuICAgICAgICAgICAgdHlwZTogcHJvcHMucG9zdFR5cGUgfHwgJ3Bvc3QnLFxuICAgICAgICAgICAgdHlwZXM6IFtdLFxuICAgICAgICAgICAgZmlsdGVyOiAnJyxcbiAgICAgICAgICAgIGZpbHRlckxvYWRpbmc6IGZhbHNlLFxuICAgICAgICAgICAgZmlsdGVyUG9zdHM6IFtdLFxuICAgICAgICAgICAgaW5pdGlhbExvYWRpbmc6IGZhbHNlLFxuICAgICAgICAgICAgc2VsZWN0ZWRQb3N0czogW10sXG4gICAgICAgIH07XG5cbiAgICAgICAgdGhpcy5hZGRQb3N0ID0gdGhpcy5hZGRQb3N0LmJpbmQodGhpcyk7XG4gICAgICAgIHRoaXMucmVtb3ZlUG9zdCA9IHRoaXMucmVtb3ZlUG9zdC5iaW5kKHRoaXMpO1xuICAgICAgICB0aGlzLmhhbmRsZUlucHV0RmlsdGVyQ2hhbmdlID0gdGhpcy5oYW5kbGVJbnB1dEZpbHRlckNoYW5nZS5iaW5kKHRoaXMpO1xuICAgICAgICB0aGlzLmRvUG9zdEZpbHRlciA9IGRlYm91bmNlKHRoaXMuZG9Qb3N0RmlsdGVyLmJpbmQodGhpcyksIDMwMCk7XG4gICAgICAgIHRoaXMuZ2V0U2VsZWN0ZWRQb3N0SWRzID0gdGhpcy5nZXRTZWxlY3RlZFBvc3RJZHMuYmluZCh0aGlzKTtcbiAgICAgICAgdGhpcy5nZXRTZWxlY3RlZFBvc3RzID0gdGhpcy5nZXRTZWxlY3RlZFBvc3RzLmJpbmQodGhpcyk7XG4gICAgfVxuXG4gICAgLyoqXG4gICAgICogV2hlbiB0aGUgY29tcG9uZW50IG1vdW50cyBpdCBjYWxscyB0aGlzIGZ1bmN0aW9uLlxuICAgICAqIEZldGNoZXMgcG9zdHMgdHlwZXMsIHNlbGVjdGVkIHBvc3RzIHRoZW4gbWFrZXMgZmlyc3QgY2FsbCBmb3IgcG9zdHNcbiAgICAgKi9cbiAgICBjb21wb25lbnREaWRNb3VudCgpIHtcbiAgICAgICAgdGhpcy5zZXRTdGF0ZSh7XG4gICAgICAgICAgICBpbml0aWFsTG9hZGluZzogdHJ1ZSxcbiAgICAgICAgfSk7XG5cbiAgICAgICAgYXBpLmdldFBvc3RUeXBlcygpXG4gICAgICAgICAgICAudGhlbigoIHJlc3BvbnNlICkgPT4ge1xuICAgICAgICAgICAgICAgIHRoaXMuc2V0U3RhdGUoe1xuICAgICAgICAgICAgICAgICAgICB0eXBlczogcmVzcG9uc2VcbiAgICAgICAgICAgICAgICB9LCAoKSA9PiB7XG4gICAgICAgICAgICAgICAgICAgIHRoaXMucmV0cmlldmVTZWxlY3RlZFBvc3RzKClcbiAgICAgICAgICAgICAgICAgICAgICAgIC50aGVuKCggc2VsZWN0ZWRQb3N0cyApID0+IHtcbiAgICAgICAgICAgICAgICAgICAgICAgICAgICBpZiggc2VsZWN0ZWRQb3N0cyApIHtcbiAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgdGhpcy5zZXRTdGF0ZSh7XG4gICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICBpbml0aWFsTG9hZGluZzogZmFsc2UsXG4gICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICBzZWxlY3RlZFBvc3RzOiBzZWxlY3RlZFBvc3RzLFxuICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICB9KTtcbiAgICAgICAgICAgICAgICAgICAgICAgICAgICB9IGVsc2Uge1xuICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICB0aGlzLnNldFN0YXRlKHtcbiAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgIGluaXRpYWxMb2FkaW5nOiBmYWxzZSxcbiAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgfSk7XG4gICAgICAgICAgICAgICAgICAgICAgICAgICAgfVxuICAgICAgICAgICAgICAgICAgICAgICAgfSlcbiAgICAgICAgICAgICAgICB9KTtcbiAgICAgICAgICAgIH0pO1xuICAgIH1cblxuICAgIC8qKlxuICAgICAqIEdldFBvc3RzIHdyYXBwZXIsIGJ1aWxkcyB0aGUgcmVxdWVzdCBhcmd1bWVudCBiYXNlZCBzdGF0ZSBhbmQgcGFyYW1ldGVycyBwYXNzZWQvXG4gICAgICogQHBhcmFtIHtvYmplY3R9IGFyZ3MgLSBkZXNpcmVkIGFyZ3VtZW50cyAoY2FuIGJlIGVtcHR5KS5cbiAgICAgKiBAcmV0dXJucyB7UHJvbWlzZTxUPn1cbiAgICAgKi9cbiAgICBnZXRQb3N0cyhhcmdzID0ge30pIHtcbiAgICAgICAgY29uc3QgcG9zdElkcyA9IHRoaXMuZ2V0U2VsZWN0ZWRQb3N0SWRzKCk7XG5cbiAgICAgICAgY29uc3QgZGVmYXVsdEFyZ3MgPSB7XG4gICAgICAgICAgICBwZXJfcGFnZTogMTAsXG4gICAgICAgICAgICB0eXBlOiB0aGlzLnN0YXRlLnR5cGUsXG4gICAgICAgICAgICBzZWFyY2g6IHRoaXMuc3RhdGUuZmlsdGVyLFxuICAgICAgICB9O1xuXG4gICAgICAgIGNvbnN0IHJlcXVlc3RBcmd1bWVudHMgPSB7XG4gICAgICAgICAgICAuLi5kZWZhdWx0QXJncyxcbiAgICAgICAgICAgIC4uLmFyZ3NcbiAgICAgICAgfTtcblxuICAgICAgICByZXF1ZXN0QXJndW1lbnRzLnJlc3RCYXNlID0gdGhpcy5zdGF0ZS50eXBlc1t0aGlzLnN0YXRlLnR5cGVdLnJlc3RfYmFzZTtcblxuICAgICAgICByZXR1cm4gYXBpLmdldFBvc3RzKHJlcXVlc3RBcmd1bWVudHMpXG4gICAgICAgICAgICAudGhlbihyZXNwb25zZSA9PiB7XG4gICAgICAgICAgICAgICAgaWYgKHJlcXVlc3RBcmd1bWVudHMuc2VhcmNoKSB7XG4gICAgICAgICAgICAgICAgICAgIHRoaXMuc2V0U3RhdGUoe1xuICAgICAgICAgICAgICAgICAgICAgICAgZmlsdGVyUG9zdHM6IHJlc3BvbnNlLmZpbHRlcigoeyBpZCB9KSA9PiBwb3N0SWRzLmluZGV4T2YoaWQpID09PSAtMSksXG4gICAgICAgICAgICAgICAgICAgIH0pO1xuXG4gICAgICAgICAgICAgICAgICAgIHJldHVybiByZXNwb25zZTtcbiAgICAgICAgICAgICAgICB9XG5cbiAgICAgICAgICAgICAgICB0aGlzLnNldFN0YXRlKHtcbiAgICAgICAgICAgICAgICAgICAgcG9zdHM6IHVuaXF1ZUJ5SWQoWy4uLnRoaXMuc3RhdGUucG9zdHMsIC4uLnJlc3BvbnNlXSksXG4gICAgICAgICAgICAgICAgfSk7XG5cbiAgICAgICAgICAgICAgICAvLyByZXR1cm4gcmVzcG9uc2UgdG8gY29udGludWUgdGhlIGNoYWluXG4gICAgICAgICAgICAgICAgcmV0dXJuIHJlc3BvbnNlO1xuICAgICAgICAgICAgfSk7XG4gICAgfVxuXG4gICAgLyoqXG4gICAgICogR2V0cyB0aGUgc2VsZWN0ZWQgcG9zdHMgYnkgaWQgZnJvbSB0aGUgYHBvc3RzYCBzdGF0ZSBvYmplY3QgYW5kIHNvcnRzIHRoZW0gYnkgdGhlaXIgcG9zaXRpb24gaW4gdGhlIHNlbGVjdGVkIGFycmF5LlxuICAgICAqIEByZXR1cm5zIEFycmF5IG9mIG9iamVjdHMuXG4gICAgICovXG4gICAgZ2V0U2VsZWN0ZWRQb3N0SWRzKCkge1xuICAgICAgICBjb25zdCB7IHNlbGVjdGVkUG9zdElkcyB9ID0gdGhpcy5wcm9wcztcblxuICAgICAgICBpZiggc2VsZWN0ZWRQb3N0SWRzICkge1xuICAgICAgICAgICAgY29uc3QgcG9zdElkcyA9IEFycmF5LmlzQXJyYXkoIHNlbGVjdGVkUG9zdElkcyApID8gc2VsZWN0ZWRQb3N0SWRzIDogc2VsZWN0ZWRQb3N0SWRzLnNwbGl0KCcsJyk7XG4gICAgICAgICAgICByZXR1cm4gcG9zdElkcztcbiAgICAgICAgfVxuXG4gICAgICAgIHJldHVybiBbXTtcbiAgICB9XG5cbiAgICAvKipcbiAgICAgKiBHZXRzIHRoZSBzZWxlY3RlZCBwb3N0cyBieSBpZCBmcm9tIHRoZSBgcG9zdHNgIHN0YXRlIG9iamVjdCBhbmQgc29ydHMgdGhlbSBieSB0aGVpciBwb3NpdGlvbiBpbiB0aGUgc2VsZWN0ZWQgYXJyYXkuXG4gICAgICogQHJldHVybnMgQXJyYXkgb2Ygb2JqZWN0cy5cbiAgICAgKi9cbiAgICBnZXRTZWxlY3RlZFBvc3RzKCBwb3N0SWRzICkge1xuICAgICAgICBjb25zdCBwb3N0TGlzdCA9IHVuaXF1ZUJ5SWQoW1xuICAgICAgICAgICAgLi4udGhpcy5zdGF0ZS5maWx0ZXJQb3N0cyxcbiAgICAgICAgICAgIC4uLnRoaXMuc3RhdGUucG9zdHNcbiAgICAgICAgXSk7XG4gICAgICAgIGNvbnN0IHNlbGVjdGVkUG9zdHMgPSBwb3N0TGlzdFxuICAgICAgICAgICAgLmZpbHRlcigoeyBpZCB9KSA9PiBwb3N0SWRzLmluZGV4T2YoaWQpICE9PSAtMSlcbiAgICAgICAgICAgIC5zb3J0KChhLCBiKSA9PiB7XG4gICAgICAgICAgICAgICAgY29uc3QgYUluZGV4ID0gcG9zdElkcy5pbmRleE9mKGEuaWQpO1xuICAgICAgICAgICAgICAgIGNvbnN0IGJJbmRleCA9IHBvc3RJZHMuaW5kZXhPZihiLmlkKTtcblxuICAgICAgICAgICAgICAgIGlmIChhSW5kZXggPiBiSW5kZXgpIHtcbiAgICAgICAgICAgICAgICAgICAgcmV0dXJuIDE7XG4gICAgICAgICAgICAgICAgfVxuXG4gICAgICAgICAgICAgICAgaWYgKGFJbmRleCA8IGJJbmRleCkge1xuICAgICAgICAgICAgICAgICAgICByZXR1cm4gLTE7XG4gICAgICAgICAgICAgICAgfVxuXG4gICAgICAgICAgICAgICAgcmV0dXJuIDA7XG4gICAgICAgICAgICB9KTtcblxuICAgICAgICB0aGlzLnNldFN0YXRlKHtcbiAgICAgICAgICAgIHNlbGVjdGVkUG9zdHM6IHNlbGVjdGVkUG9zdHMsXG4gICAgICAgIH0pO1xuICAgIH1cblxuICAgIC8qKlxuICAgICAqIE1ha2VzIHRoZSBuZWNlc3NhcnkgYXBpIGNhbGxzIHRvIGZldGNoIHRoZSBzZWxlY3RlZCBwb3N0cyBhbmQgcmV0dXJucyBhIHByb21pc2UuXG4gICAgICogQHJldHVybnMgeyp9XG4gICAgICovXG4gICAgcmV0cmlldmVTZWxlY3RlZFBvc3RzKCkge1xuICAgICAgICBjb25zdCB7IHBvc3RUeXBlLCBzZWxlY3RlZFBvc3RJZHMgfSA9IHRoaXMucHJvcHM7XG4gICAgICAgIGNvbnN0IHsgdHlwZXMgfSA9IHRoaXMuc3RhdGU7XG5cbiAgICAgICAgY29uc3QgcG9zdElkcyA9IHRoaXMuZ2V0U2VsZWN0ZWRQb3N0SWRzKCkuam9pbignLCcpO1xuXG4gICAgICAgIGlmICggISBwb3N0SWRzICkge1xuICAgICAgICAgICAgLy8gcmV0dXJuIGEgZmFrZSBwcm9taXNlIHRoYXQgYXV0byByZXNvbHZlcy5cbiAgICAgICAgICAgIHJldHVybiBuZXcgUHJvbWlzZSgocmVzb2x2ZSkgPT4gcmVzb2x2ZSgpKTtcbiAgICAgICAgfVxuXG4gICAgICAgIGxldCBwb3N0X2FyZ3MgPSB7XG4gICAgICAgICAgICBpbmNsdWRlOiBwb3N0SWRzLFxuICAgICAgICAgICAgcGVyX3BhZ2U6IDEwMCxcbiAgICAgICAgICAgIHBvc3RUeXBlXG4gICAgICAgIH07XG5cbiAgICAgICAgaWYoIHRoaXMucHJvcHMucG9zdFN0YXR1cyApIHtcbiAgICAgICAgICAgIHBvc3RfYXJncy5zdGF0dXMgPSB0aGlzLnByb3BzLnBvc3RTdGF0dXM7XG4gICAgICAgIH1cblxuICAgICAgICByZXR1cm4gdGhpcy5nZXRQb3N0cyh7XG4gICAgICAgICAgICAuLi5wb3N0X2FyZ3NcbiAgICAgICAgfSk7XG4gICAgfVxuXG4gICAgLyoqXG4gICAgICogQWRkcyBkZXNpcmVkIHBvc3QgaWQgdG8gdGhlIHNlbGVjdGVkUG9zdElkcyBMaXN0XG4gICAgICogQHBhcmFtIHtJbnRlZ2VyfSBwb3N0X2lkXG4gICAgICovXG4gICAgYWRkUG9zdChwb3N0X2lkKSB7XG4gICAgICAgIGlmICh0aGlzLnN0YXRlLmZpbHRlcikge1xuICAgICAgICAgICAgY29uc3QgcG9zdCA9IHRoaXMuc3RhdGUuZmlsdGVyUG9zdHMuZmlsdGVyKHAgPT4gcC5pZCA9PT0gcG9zdF9pZCk7XG4gICAgICAgICAgICBjb25zdCBwb3N0cyA9IHVuaXF1ZUJ5SWQoW1xuICAgICAgICAgICAgICAgIC4uLnRoaXMuc3RhdGUucG9zdHMsXG4gICAgICAgICAgICAgICAgLi4ucG9zdFxuICAgICAgICAgICAgXSk7XG5cbiAgICAgICAgICAgIHRoaXMuc2V0U3RhdGUoe1xuICAgICAgICAgICAgICAgIHBvc3RzXG4gICAgICAgICAgICB9KTtcbiAgICAgICAgfVxuXG4gICAgICAgIGlmKCB0aGlzLnByb3BzLnNlbGVjdFNpbmdsZSApIHtcbiAgICAgICAgICAgIGNvbnN0IHNlbGVjdGVkUG9zdElkcyA9IFsgcG9zdF9pZCBdO1xuICAgICAgICAgICAgdGhpcy5wcm9wcy51cGRhdGVTZWxlY3RlZFBvc3RJZHMoIHNlbGVjdGVkUG9zdElkcyApO1xuICAgICAgICAgICAgdGhpcy5nZXRTZWxlY3RlZFBvc3RzKCBzZWxlY3RlZFBvc3RJZHMgKTtcbiAgICAgICAgfSBlbHNlIHtcbiAgICAgICAgICAgIGNvbnN0IHBvc3RJZHMgPSB0aGlzLmdldFNlbGVjdGVkUG9zdElkcygpO1xuICAgICAgICAgICAgY29uc3Qgc2VsZWN0ZWRQb3N0SWRzID0gWyAuLi5wb3N0SWRzLCBwb3N0X2lkIF07XG4gICAgICAgICAgICB0aGlzLnByb3BzLnVwZGF0ZVNlbGVjdGVkUG9zdElkcyggc2VsZWN0ZWRQb3N0SWRzICk7XG4gICAgICAgICAgICB0aGlzLmdldFNlbGVjdGVkUG9zdHMoIHNlbGVjdGVkUG9zdElkcyApO1xuICAgICAgICB9XG4gICAgfVxuXG4gICAgLyoqXG4gICAgICogUmVtb3ZlcyBkZXNpcmVkIHBvc3QgaWQgdG8gdGhlIHNlbGVjdGVkUG9zdElkcyBMaXN0XG4gICAgICogQHBhcmFtIHtJbnRlZ2VyfSBwb3N0X2lkXG4gICAgICovXG4gICAgcmVtb3ZlUG9zdChwb3N0X2lkKSB7XG4gICAgICAgIGNvbnN0IHBvc3RJZHMgPSB0aGlzLmdldFNlbGVjdGVkUG9zdElkcygpO1xuICAgICAgICBjb25zdCBzZWxlY3RlZFBvc3RJZHMgPSBbIC4uLnBvc3RJZHMgXS5maWx0ZXIoaWQgPT4gaWQgIT09IHBvc3RfaWQpO1xuICAgICAgICB0aGlzLnByb3BzLnVwZGF0ZVNlbGVjdGVkUG9zdElkcyggc2VsZWN0ZWRQb3N0SWRzICk7XG4gICAgICAgIHRoaXMuZ2V0U2VsZWN0ZWRQb3N0cyggc2VsZWN0ZWRQb3N0SWRzICk7XG4gICAgfVxuXG4gICAgLyoqXG4gICAgICogSGFuZGxlcyB0aGUgc2VhcmNoIGJveCBpbnB1dCB2YWx1ZVxuICAgICAqIEBwYXJhbSBzdHJpbmcgdHlwZSAtIGNvbWVzIGZyb20gdGhlIGV2ZW50IG9iamVjdCB0YXJnZXQuXG4gICAgICovXG4gICAgaGFuZGxlSW5wdXRGaWx0ZXJDaGFuZ2UoeyB0YXJnZXQ6IHsgdmFsdWU6ZmlsdGVyID0gJycgfSA9IHt9IH0gPSB7fSkge1xuICAgICAgICB0aGlzLnNldFN0YXRlKHtcbiAgICAgICAgICAgIGZpbHRlclxuICAgICAgICB9LCAoKSA9PiB7XG4gICAgICAgICAgICBpZiAoIWZpbHRlcikge1xuICAgICAgICAgICAgICAgIC8vIHJlbW92ZSBmaWx0ZXJlZCBwb3N0c1xuICAgICAgICAgICAgICAgIHJldHVybiB0aGlzLnNldFN0YXRlKHsgZmlsdGVyZWRQb3N0czogW10sIGZpbHRlcmluZzogZmFsc2UgfSk7XG4gICAgICAgICAgICB9XG5cbiAgICAgICAgICAgIHRoaXMuZG9Qb3N0RmlsdGVyKCk7XG4gICAgICAgIH0pXG4gICAgfVxuXG4gICAgLyoqXG4gICAgICogQWN0dWFsIGFwaSBjYWxsIGZvciBzZWFyY2hpbmcgZm9yIHF1ZXJ5LCB0aGlzIGZ1bmN0aW9uIGlzIGRlYm91bmNlZCBpbiBjb25zdHJ1Y3Rvci5cbiAgICAgKi9cbiAgICBkb1Bvc3RGaWx0ZXIoKSB7XG4gICAgICAgIGNvbnN0IHsgZmlsdGVyID0gJycgfSA9IHRoaXMuc3RhdGU7XG5cbiAgICAgICAgaWYgKCFmaWx0ZXIpIHtcbiAgICAgICAgICAgIHJldHVybjtcbiAgICAgICAgfVxuXG4gICAgICAgIHRoaXMuc2V0U3RhdGUoe1xuICAgICAgICAgICAgZmlsdGVyaW5nOiB0cnVlLFxuICAgICAgICAgICAgZmlsdGVyTG9hZGluZzogdHJ1ZVxuICAgICAgICB9KTtcblxuICAgICAgICBsZXQgcG9zdF9hcmdzID0ge307XG5cbiAgICAgICAgaWYoIHRoaXMucHJvcHMucG9zdFN0YXR1cyApIHtcbiAgICAgICAgICAgIHBvc3RfYXJncy5zdGF0dXMgPSB0aGlzLnByb3BzLnBvc3RTdGF0dXM7XG4gICAgICAgIH1cblxuICAgICAgICB0aGlzLmdldFBvc3RzKHtcbiAgICAgICAgICAgIC4uLnBvc3RfYXJnc1xuICAgICAgICB9KS50aGVuKCgpID0+IHtcbiAgICAgICAgICAgIHRoaXMuc2V0U3RhdGUoe1xuICAgICAgICAgICAgICAgIGZpbHRlckxvYWRpbmc6IGZhbHNlXG4gICAgICAgICAgICB9KTtcbiAgICAgICAgfSk7XG4gICAgfVxuXG4gICAgLyoqXG4gICAgICogUmVuZGVycyB0aGUgUG9zdFNlbGVjdG9yIGNvbXBvbmVudC5cbiAgICAgKi9cbiAgICByZW5kZXIoKSB7XG4gICAgICAgIGNvbnN0IHBvc3RMaXN0ID0gdGhpcy5zdGF0ZS5maWx0ZXJpbmcgJiYgIXRoaXMuc3RhdGUuZmlsdGVyTG9hZGluZyA/IHRoaXMuc3RhdGUuZmlsdGVyUG9zdHMgOiBbXTtcblxuICAgICAgICBjb25zdCBhZGRJY29uID0gPEljb24gaWNvbj1cInBsdXNcIiAvPjtcbiAgICAgICAgY29uc3QgcmVtb3ZlSWNvbiA9IDxJY29uIGljb249XCJtaW51c1wiIC8+O1xuXG4gICAgICAgIGNvbnN0IHNlYXJjaGlucHV0dW5pcXVlSWQgPSAnc2VhcmNoaW5wdXQtJyArIE1hdGgucmFuZG9tKCkudG9TdHJpbmcoMzYpLnN1YnN0cigyLCAxNik7XG5cbiAgICAgICAgcmV0dXJuIChcbiAgICAgICAgICAgIDxkaXYgY2xhc3NOYW1lPVwiY29tcG9uZW50cy1iYXNlLWNvbnRyb2wgY29tcG9uZW50cy1wb3N0LXNlbGVjdG9yXCI+XG4gICAgICAgICAgICAgICAgPGRpdiBjbGFzc05hbWU9XCJjb21wb25lbnRzLWJhc2UtY29udHJvbF9fZmllbGQtLXNlbGVjdGVkXCI+XG4gICAgICAgICAgICAgICAgICAgIDxoMj57X18oJ1NlYXJjaCBQb3N0JywgJ21hc3ZpZGVvcycpfTwvaDI+XG4gICAgICAgICAgICAgICAgICAgIDxJdGVtTGlzdFxuICAgICAgICAgICAgICAgICAgICAgICAgaXRlbXM9eyBbLi4udGhpcy5zdGF0ZS5zZWxlY3RlZFBvc3RzXSB9XG4gICAgICAgICAgICAgICAgICAgICAgICBsb2FkaW5nPXt0aGlzLnN0YXRlLmluaXRpYWxMb2FkaW5nfVxuICAgICAgICAgICAgICAgICAgICAgICAgYWN0aW9uPXt0aGlzLnJlbW92ZVBvc3R9XG4gICAgICAgICAgICAgICAgICAgICAgICBpY29uPXtyZW1vdmVJY29ufVxuICAgICAgICAgICAgICAgICAgICAvPlxuICAgICAgICAgICAgICAgIDwvZGl2PlxuICAgICAgICAgICAgICAgIDxkaXYgY2xhc3NOYW1lPVwiY29tcG9uZW50cy1iYXNlLWNvbnRyb2xfX2ZpZWxkXCI+XG4gICAgICAgICAgICAgICAgICAgIDxsYWJlbCBodG1sRm9yPXtzZWFyY2hpbnB1dHVuaXF1ZUlkfSBjbGFzc05hbWU9XCJjb21wb25lbnRzLWJhc2UtY29udHJvbF9fbGFiZWxcIj5cbiAgICAgICAgICAgICAgICAgICAgICAgIDxJY29uIGljb249XCJzZWFyY2hcIiAvPlxuICAgICAgICAgICAgICAgICAgICA8L2xhYmVsPlxuICAgICAgICAgICAgICAgICAgICA8aW5wdXRcbiAgICAgICAgICAgICAgICAgICAgICAgIGNsYXNzTmFtZT1cImNvbXBvbmVudHMtdGV4dC1jb250cm9sX19pbnB1dFwiXG4gICAgICAgICAgICAgICAgICAgICAgICBpZD17c2VhcmNoaW5wdXR1bmlxdWVJZH1cbiAgICAgICAgICAgICAgICAgICAgICAgIHR5cGU9XCJzZWFyY2hcIlxuICAgICAgICAgICAgICAgICAgICAgICAgcGxhY2Vob2xkZXI9e19fKCdQbGVhc2UgZW50ZXIgeW91ciBzZWFyY2ggcXVlcnkuLi4nLCAnbWFzdmlkZW9zJyl9XG4gICAgICAgICAgICAgICAgICAgICAgICB2YWx1ZT17dGhpcy5zdGF0ZS5maWx0ZXJ9XG4gICAgICAgICAgICAgICAgICAgICAgICBvbkNoYW5nZT17dGhpcy5oYW5kbGVJbnB1dEZpbHRlckNoYW5nZX1cbiAgICAgICAgICAgICAgICAgICAgLz5cbiAgICAgICAgICAgICAgICAgICAgPEl0ZW1MaXN0XG4gICAgICAgICAgICAgICAgICAgICAgICBpdGVtcz17cG9zdExpc3R9XG4gICAgICAgICAgICAgICAgICAgICAgICBsb2FkaW5nPXt0aGlzLnN0YXRlLmluaXRpYWxMb2FkaW5nfHx0aGlzLnN0YXRlLmxvYWRpbmd8fHRoaXMuc3RhdGUuZmlsdGVyTG9hZGluZ31cbiAgICAgICAgICAgICAgICAgICAgICAgIGZpbHRlcmVkPXt0aGlzLnN0YXRlLmZpbHRlcmluZ31cbiAgICAgICAgICAgICAgICAgICAgICAgIGFjdGlvbj17dGhpcy5hZGRQb3N0fVxuICAgICAgICAgICAgICAgICAgICAgICAgaWNvbj17YWRkSWNvbn1cbiAgICAgICAgICAgICAgICAgICAgLz5cbiAgICAgICAgICAgICAgICA8L2Rpdj5cbiAgICAgICAgICAgIDwvZGl2PlxuICAgICAgICApO1xuICAgIH1cbn0iLCJpbXBvcnQgeyBQb3N0U2VsZWN0b3IgfSBmcm9tICcuL1Bvc3RTZWxlY3Rvcic7XG5pbXBvcnQgeyBUZXJtU2VsZWN0b3IgfSBmcm9tICcuL1Rlcm1TZWxlY3Rvcic7XG5cbmNvbnN0IHsgX18gfSA9IHdwLmkxOG47XG5jb25zdCB7IENvbXBvbmVudCB9ID0gd3AuZWxlbWVudDtcbmNvbnN0IHsgUmFuZ2VDb250cm9sLCBTZWxlY3RDb250cm9sLCBDaGVja2JveENvbnRyb2wgfSA9IHdwLmNvbXBvbmVudHM7XG5jb25zdCB7IGFwcGx5RmlsdGVycyB9ID0gd3AuaG9va3M7XG5cbi8qKlxuICogU2hvcnRjb2RlQXR0cyBDb21wb25lbnRcbiAqL1xuZXhwb3J0IGNsYXNzIFNob3J0Y29kZUF0dHMgZXh0ZW5kcyBDb21wb25lbnQge1xuICAgIC8qKlxuICAgICAqIENvbnN0cnVjdG9yIGZvciBTaG9ydGNvZGVBdHRzIENvbXBvbmVudC5cbiAgICAgKiBTZXRzIHVwIHN0YXRlLCBhbmQgY3JlYXRlcyBiaW5kaW5ncyBmb3IgZnVuY3Rpb25zLlxuICAgICAqIEBwYXJhbSBvYmplY3QgcHJvcHMgLSBjdXJyZW50IGNvbXBvbmVudCBwcm9wZXJ0aWVzLlxuICAgICAqL1xuICAgIGNvbnN0cnVjdG9yKHByb3BzKSB7XG4gICAgICAgIHN1cGVyKC4uLmFyZ3VtZW50cyk7XG4gICAgICAgIHRoaXMucHJvcHMgPSBwcm9wcztcblxuICAgICAgICB0aGlzLm9uQ2hhbmdlTGltaXQgPSB0aGlzLm9uQ2hhbmdlTGltaXQuYmluZCh0aGlzKTtcbiAgICAgICAgdGhpcy5vbkNoYW5nZUNvbHVtbnMgPSB0aGlzLm9uQ2hhbmdlQ29sdW1ucy5iaW5kKHRoaXMpO1xuICAgICAgICB0aGlzLm9uQ2hhbmdlT3JkZXJieSA9IHRoaXMub25DaGFuZ2VPcmRlcmJ5LmJpbmQodGhpcyk7XG4gICAgICAgIHRoaXMub25DaGFuZ2VPcmRlciA9IHRoaXMub25DaGFuZ2VPcmRlci5iaW5kKHRoaXMpO1xuICAgICAgICB0aGlzLm9uQ2hhbmdlSWRzID0gdGhpcy5vbkNoYW5nZUlkcy5iaW5kKHRoaXMpO1xuICAgICAgICB0aGlzLm9uQ2hhbmdlQ2F0ZWdvcnkgPSB0aGlzLm9uQ2hhbmdlQ2F0ZWdvcnkuYmluZCh0aGlzKTtcbiAgICAgICAgdGhpcy5vbkNoYW5nZUdlbnJlID0gdGhpcy5vbkNoYW5nZUdlbnJlLmJpbmQodGhpcyk7XG4gICAgICAgIHRoaXMub25DaGFuZ2VUYWcgPSB0aGlzLm9uQ2hhbmdlVGFnLmJpbmQodGhpcyk7XG4gICAgICAgIHRoaXMub25DaGFuZ2VGZWF0dXJlZCA9IHRoaXMub25DaGFuZ2VGZWF0dXJlZC5iaW5kKHRoaXMpO1xuICAgICAgICB0aGlzLm9uQ2hhbmdlVG9wUmF0ZWQgPSB0aGlzLm9uQ2hhbmdlVG9wUmF0ZWQuYmluZCh0aGlzKTtcbiAgICB9XG5cbiAgICBvbkNoYW5nZUxpbWl0KCBuZXdMaW1pdCApIHtcbiAgICAgICAgdGhpcy5wcm9wcy51cGRhdGVTaG9ydGNvZGVBdHRzKHtcbiAgICAgICAgICAgIGxpbWl0OiBuZXdMaW1pdFxuICAgICAgICB9KTtcbiAgICB9XG5cbiAgICBvbkNoYW5nZUNvbHVtbnMoIG5ld0NvbHVtbnMgKSB7XG4gICAgICAgIHRoaXMucHJvcHMudXBkYXRlU2hvcnRjb2RlQXR0cyh7XG4gICAgICAgICAgICBjb2x1bW5zOiBuZXdDb2x1bW5zXG4gICAgICAgIH0pO1xuICAgIH1cblxuICAgIG9uQ2hhbmdlT3JkZXJieSggbmV3T3JkZXJieSApIHtcbiAgICAgICAgdGhpcy5wcm9wcy51cGRhdGVTaG9ydGNvZGVBdHRzKHtcbiAgICAgICAgICAgIG9yZGVyYnk6IG5ld09yZGVyYnlcbiAgICAgICAgfSk7XG4gICAgfVxuXG4gICAgb25DaGFuZ2VPcmRlciggbmV3T3JkZXIgKSB7XG4gICAgICAgIHRoaXMucHJvcHMudXBkYXRlU2hvcnRjb2RlQXR0cyh7XG4gICAgICAgICAgICBvcmRlcjogbmV3T3JkZXJcbiAgICAgICAgfSk7XG4gICAgfVxuXG4gICAgb25DaGFuZ2VJZHMoIG5ld0lkcyApIHtcbiAgICAgICAgdGhpcy5wcm9wcy51cGRhdGVTaG9ydGNvZGVBdHRzKHtcbiAgICAgICAgICAgIGlkczogbmV3SWRzLmpvaW4oJywnKVxuICAgICAgICB9KTtcbiAgICB9XG5cbiAgICBvbkNoYW5nZUNhdGVnb3J5KCBuZXdDYXRlZ29yeSApIHtcbiAgICAgICAgdGhpcy5wcm9wcy51cGRhdGVTaG9ydGNvZGVBdHRzKHtcbiAgICAgICAgICAgIGNhdGVnb3J5OiBuZXdDYXRlZ29yeS5qb2luKCcsJylcbiAgICAgICAgfSk7XG4gICAgfVxuXG4gICAgb25DaGFuZ2VHZW5yZSggbmV3R2VucmUgKSB7XG4gICAgICAgIHRoaXMucHJvcHMudXBkYXRlU2hvcnRjb2RlQXR0cyh7XG4gICAgICAgICAgICBnZW5yZTogbmV3R2VucmUuam9pbignLCcpXG4gICAgICAgIH0pO1xuICAgIH1cblxuICAgIG9uQ2hhbmdlVGFnKCBuZXdUYWcgKSB7XG4gICAgICAgIHRoaXMucHJvcHMudXBkYXRlU2hvcnRjb2RlQXR0cyh7XG4gICAgICAgICAgICB0YWc6IG5ld1RhZy5qb2luKCcsJylcbiAgICAgICAgfSk7XG4gICAgfVxuXG4gICAgb25DaGFuZ2VGZWF0dXJlZCggbmV3RmVhdHVyZWQgKSB7XG4gICAgICAgIHRoaXMucHJvcHMudXBkYXRlU2hvcnRjb2RlQXR0cyh7XG4gICAgICAgICAgICBmZWF0dXJlZDogbmV3RmVhdHVyZWRcbiAgICAgICAgfSk7XG4gICAgfVxuXG4gICAgb25DaGFuZ2VUb3BSYXRlZCggbmV3VG9wUmF0ZWQgKSB7XG4gICAgICAgIHRoaXMucHJvcHMudXBkYXRlU2hvcnRjb2RlQXR0cyh7XG4gICAgICAgICAgICB0b3BfcmF0ZWQ6IG5ld1RvcFJhdGVkXG4gICAgICAgIH0pO1xuICAgIH1cblxuICAgIC8qKlxuICAgICAqIFJlbmRlcnMgdGhlIFNob3J0Y29kZUF0dHMgY29tcG9uZW50LlxuICAgICAqL1xuICAgIHJlbmRlcigpIHtcbiAgICAgICAgY29uc3QgeyBhdHRyaWJ1dGVzLCBwb3N0VHlwZSwgY2F0VGF4b25vbXksIHRhZ1RheG9ub215LCBtaW5MaW1pdCA9IDEsIG1heExpbWl0ID0gMjAsIG1pbkNvbHVtbnMgPSAxLCBtYXhDb2x1bW5zID0gNiwgaGlkZUZpZWxkcyB9ID0gdGhpcy5wcm9wcztcbiAgICAgICAgY29uc3QgeyBsaW1pdCwgY29sdW1ucywgb3JkZXJieSwgb3JkZXIsIGlkcywgY2F0ZWdvcnksIGdlbnJlLCB0YWcsIGZlYXR1cmVkLCB0b3BfcmF0ZWQgfSA9IGF0dHJpYnV0ZXM7XG5cbiAgICAgICAgcmV0dXJuIChcbiAgICAgICAgICAgIDxkaXY+XG4gICAgICAgICAgICAgICAgeyAhKCBoaWRlRmllbGRzICYmIGhpZGVGaWVsZHMuaW5jbHVkZXMoJ2xpbWl0JykgKSA/IChcbiAgICAgICAgICAgICAgICA8UmFuZ2VDb250cm9sXG4gICAgICAgICAgICAgICAgICAgIGxhYmVsPXtfXygnTGltaXQnLCAnbWFzdmlkZW9zJyl9XG4gICAgICAgICAgICAgICAgICAgIHZhbHVlPXsgbGltaXQgfVxuICAgICAgICAgICAgICAgICAgICBvbkNoYW5nZT17IHRoaXMub25DaGFuZ2VMaW1pdCB9XG4gICAgICAgICAgICAgICAgICAgIG1pbj17IGFwcGx5RmlsdGVycyggJ21hc3ZpZGVvcy5jb21wb25lbnQuc2hvcnRjb2RlQXR0cy5saW1pdC5taW4nLCBtaW5MaW1pdCApIH1cbiAgICAgICAgICAgICAgICAgICAgbWF4PXsgYXBwbHlGaWx0ZXJzKCAnbWFzdmlkZW9zLmNvbXBvbmVudC5zaG9ydGNvZGVBdHRzLmxpbWl0Lm1heCcsIG1heExpbWl0ICkgfVxuICAgICAgICAgICAgICAgIC8+XG4gICAgICAgICAgICAgICAgKSA6ICcnIH1cbiAgICAgICAgICAgICAgICB7ICEoIGhpZGVGaWVsZHMgJiYgaGlkZUZpZWxkcy5pbmNsdWRlcygnY29sdW1ucycpICkgPyAoXG4gICAgICAgICAgICAgICAgPFJhbmdlQ29udHJvbFxuICAgICAgICAgICAgICAgICAgICBsYWJlbD17X18oJ0NvbHVtbnMnLCAnbWFzdmlkZW9zJyl9XG4gICAgICAgICAgICAgICAgICAgIHZhbHVlPXsgY29sdW1ucyB9XG4gICAgICAgICAgICAgICAgICAgIG9uQ2hhbmdlPXsgdGhpcy5vbkNoYW5nZUNvbHVtbnMgfVxuICAgICAgICAgICAgICAgICAgICBtaW49eyBhcHBseUZpbHRlcnMoICdtYXN2aWRlb3MuY29tcG9uZW50LnNob3J0Y29kZUF0dHMuY29sdW1ucy5taW4nLCBtaW5Db2x1bW5zICkgfVxuICAgICAgICAgICAgICAgICAgICBtYXg9eyBhcHBseUZpbHRlcnMoICdtYXN2aWRlb3MuY29tcG9uZW50LnNob3J0Y29kZUF0dHMuY29sdW1ucy5tYXgnLCBtYXhDb2x1bW5zICkgfVxuICAgICAgICAgICAgICAgIC8+XG4gICAgICAgICAgICAgICAgKSA6ICcnIH1cbiAgICAgICAgICAgICAgICB7ICEoIGhpZGVGaWVsZHMgJiYgaGlkZUZpZWxkcy5pbmNsdWRlcygnb3JkZXJieScpICkgPyAoXG4gICAgICAgICAgICAgICAgPFNlbGVjdENvbnRyb2xcbiAgICAgICAgICAgICAgICAgICAgbGFiZWw9e19fKCdPcmRlcmJ5JywgJ21hc3ZpZGVvcycpfVxuICAgICAgICAgICAgICAgICAgICB2YWx1ZT17IG9yZGVyYnkgfVxuICAgICAgICAgICAgICAgICAgICBvcHRpb25zPXsgYXBwbHlGaWx0ZXJzKCAnbWFzdmlkZW9zLmNvbXBvbmVudC5zaG9ydGNvZGVBdHRzLm9yZGVyYnkub3B0aW9ucycsIFtcbiAgICAgICAgICAgICAgICAgICAgICAgIHsgbGFiZWw6IF9fKCdUaXRsZScsICdtYXN2aWRlb3MnKSwgdmFsdWU6ICd0aXRsZScgfSxcbiAgICAgICAgICAgICAgICAgICAgICAgIHsgbGFiZWw6IF9fKCdEYXRlJywgJ21hc3ZpZGVvcycpLCB2YWx1ZTogKCBwb3N0VHlwZSA9PT0gJ21vdmllJyA/ICdyZWxlYXNlX2RhdGUnIDogJ2RhdGUnICkgfSxcbiAgICAgICAgICAgICAgICAgICAgICAgIHsgbGFiZWw6IF9fKCdJRCcsICdtYXN2aWRlb3MnKSwgdmFsdWU6ICdpZCcgfSxcbiAgICAgICAgICAgICAgICAgICAgICAgIHsgbGFiZWw6IF9fKCdSYW5kb20nLCAnbWFzdmlkZW9zJyksIHZhbHVlOiAncmFuZCcgfSxcbiAgICAgICAgICAgICAgICAgICAgXSwgdGhpcy5wcm9wcyApIH1cbiAgICAgICAgICAgICAgICAgICAgb25DaGFuZ2U9eyB0aGlzLm9uQ2hhbmdlT3JkZXJieSB9XG4gICAgICAgICAgICAgICAgLz5cbiAgICAgICAgICAgICAgICApIDogJycgfVxuICAgICAgICAgICAgICAgIHsgISggaGlkZUZpZWxkcyAmJiBoaWRlRmllbGRzLmluY2x1ZGVzKCdvcmRlcicpICkgPyAoXG4gICAgICAgICAgICAgICAgPFNlbGVjdENvbnRyb2xcbiAgICAgICAgICAgICAgICAgICAgbGFiZWw9e19fKCdPcmRlcicsICdtYXN2aWRlb3MnKX1cbiAgICAgICAgICAgICAgICAgICAgdmFsdWU9eyBvcmRlciB9XG4gICAgICAgICAgICAgICAgICAgIG9wdGlvbnM9eyBhcHBseUZpbHRlcnMoICdtYXN2aWRlb3MuY29tcG9uZW50LnNob3J0Y29kZUF0dHMub3JkZXIub3B0aW9ucycsIFtcbiAgICAgICAgICAgICAgICAgICAgICAgIHsgbGFiZWw6IF9fKCdBU0MnLCAnbWFzdmlkZW9zJyksIHZhbHVlOiAnQVNDJyB9LFxuICAgICAgICAgICAgICAgICAgICAgICAgeyBsYWJlbDogX18oJ0RFU0MnLCAnbWFzdmlkZW9zJyksIHZhbHVlOiAnREVTQycgfSxcbiAgICAgICAgICAgICAgICAgICAgXSwgdGhpcy5wcm9wcyApIH1cbiAgICAgICAgICAgICAgICAgICAgb25DaGFuZ2U9eyB0aGlzLm9uQ2hhbmdlT3JkZXIgfVxuICAgICAgICAgICAgICAgIC8+XG4gICAgICAgICAgICAgICAgKSA6ICcnIH1cbiAgICAgICAgICAgICAgICB7ICEoIGhpZGVGaWVsZHMgJiYgaGlkZUZpZWxkcy5pbmNsdWRlcygnaWRzJykgKSA/IChcbiAgICAgICAgICAgICAgICA8UG9zdFNlbGVjdG9yXG4gICAgICAgICAgICAgICAgICAgIHBvc3RUeXBlID0geyBwb3N0VHlwZSB9XG4gICAgICAgICAgICAgICAgICAgIHNlbGVjdGVkUG9zdElkcz17IGlkcyA/IGlkcy5zcGxpdCgnLCcpLm1hcChOdW1iZXIpIDogW10gfVxuICAgICAgICAgICAgICAgICAgICB1cGRhdGVTZWxlY3RlZFBvc3RJZHM9eyB0aGlzLm9uQ2hhbmdlSWRzIH1cbiAgICAgICAgICAgICAgICAvPlxuICAgICAgICAgICAgICAgICkgOiAnJyB9XG4gICAgICAgICAgICAgICAgeyAoIHBvc3RUeXBlID09PSAndmlkZW8nICkgJiYgY2F0VGF4b25vbXkgJiYgISggaGlkZUZpZWxkcyAmJiBoaWRlRmllbGRzLmluY2x1ZGVzKCdjYXRlZ29yeScpICkgPyAoXG4gICAgICAgICAgICAgICAgPFRlcm1TZWxlY3RvclxuICAgICAgICAgICAgICAgICAgICBwb3N0VHlwZSA9IHsgcG9zdFR5cGUgfVxuICAgICAgICAgICAgICAgICAgICB0YXhvbm9teSA9IHsgY2F0VGF4b25vbXkgfVxuICAgICAgICAgICAgICAgICAgICB0aXRsZSA9IHsgX18oJ1NlYXJjaCBDYXRlZ29yeScsICdtYXN2aWRlb3MnKSB9XG4gICAgICAgICAgICAgICAgICAgIHNlbGVjdGVkVGVybUlkcz17IGNhdGVnb3J5ID8gY2F0ZWdvcnkuc3BsaXQoJywnKS5tYXAoTnVtYmVyKSA6IFtdIH1cbiAgICAgICAgICAgICAgICAgICAgdXBkYXRlU2VsZWN0ZWRUZXJtSWRzPXsgdGhpcy5vbkNoYW5nZUNhdGVnb3J5IH1cbiAgICAgICAgICAgICAgICAvPlxuICAgICAgICAgICAgICAgICkgOiAoIGNhdFRheG9ub215ICYmICEoIGhpZGVGaWVsZHMgJiYgaGlkZUZpZWxkcy5pbmNsdWRlcygnZ2VucmUnKSApID8gKFxuICAgICAgICAgICAgICAgIDxUZXJtU2VsZWN0b3JcbiAgICAgICAgICAgICAgICAgICAgcG9zdFR5cGUgPSB7IHBvc3RUeXBlIH1cbiAgICAgICAgICAgICAgICAgICAgdGF4b25vbXkgPSB7IGNhdFRheG9ub215IH1cbiAgICAgICAgICAgICAgICAgICAgdGl0bGUgPSB7IF9fKCdTZWFyY2ggR2VucmUnLCAnbWFzdmlkZW9zJykgfVxuICAgICAgICAgICAgICAgICAgICBzZWxlY3RlZFRlcm1JZHM9eyBnZW5yZSA/IGdlbnJlLnNwbGl0KCcsJykubWFwKE51bWJlcikgOiBbXSB9XG4gICAgICAgICAgICAgICAgICAgIHVwZGF0ZVNlbGVjdGVkVGVybUlkcz17IHRoaXMub25DaGFuZ2VHZW5yZSB9XG4gICAgICAgICAgICAgICAgLz5cbiAgICAgICAgICAgICAgICApIDogJycgKSB9XG4gICAgICAgICAgICAgICAgeyAhKCBoaWRlRmllbGRzICYmIGhpZGVGaWVsZHMuaW5jbHVkZXMoJ3RhZycpICkgPyAoXG4gICAgICAgICAgICAgICAgPFRlcm1TZWxlY3RvclxuICAgICAgICAgICAgICAgICAgICBwb3N0VHlwZSA9IHsgcG9zdFR5cGUgfVxuICAgICAgICAgICAgICAgICAgICB0YXhvbm9teSA9IHsgdGFnVGF4b25vbXkgfVxuICAgICAgICAgICAgICAgICAgICB0aXRsZSA9IHsgX18oJ1NlYXJjaCBUYWcnLCAnbWFzdmlkZW9zJykgfVxuICAgICAgICAgICAgICAgICAgICBzZWxlY3RlZFRlcm1JZHM9eyB0YWcgPyB0YWcuc3BsaXQoJywnKS5tYXAoTnVtYmVyKSA6IFtdIH1cbiAgICAgICAgICAgICAgICAgICAgdXBkYXRlU2VsZWN0ZWRUZXJtSWRzPXsgdGhpcy5vbkNoYW5nZVRhZyB9XG4gICAgICAgICAgICAgICAgLz5cbiAgICAgICAgICAgICAgICApIDogJycgfVxuICAgICAgICAgICAgICAgIHsgISggaGlkZUZpZWxkcyAmJiBoaWRlRmllbGRzLmluY2x1ZGVzKCdmZWF0dXJlZCcpICkgPyAoXG4gICAgICAgICAgICAgICAgPENoZWNrYm94Q29udHJvbFxuICAgICAgICAgICAgICAgICAgICBsYWJlbD17X18oJ0ZlYXR1cmVkJywgJ21hc3ZpZGVvcycpfVxuICAgICAgICAgICAgICAgICAgICBoZWxwPXtfXygnQ2hlY2sgdG8gc2VsZWN0IGZlYXR1cmVkIHBvc3RzLicsICdtYXN2aWRlb3MnKX1cbiAgICAgICAgICAgICAgICAgICAgY2hlY2tlZD17IGZlYXR1cmVkIH1cbiAgICAgICAgICAgICAgICAgICAgb25DaGFuZ2U9eyB0aGlzLm9uQ2hhbmdlRmVhdHVyZWQgfVxuICAgICAgICAgICAgICAgIC8+XG4gICAgICAgICAgICAgICAgKSA6ICcnIH1cbiAgICAgICAgICAgICAgICB7ICEoIGhpZGVGaWVsZHMgJiYgaGlkZUZpZWxkcy5pbmNsdWRlcygndG9wX3JhdGVkJykgKSA/IChcbiAgICAgICAgICAgICAgICA8Q2hlY2tib3hDb250cm9sXG4gICAgICAgICAgICAgICAgICAgIGxhYmVsPXtfXygnVG9wIFJhdGVkJywgJ21hc3ZpZGVvcycpfVxuICAgICAgICAgICAgICAgICAgICBoZWxwPXtfXygnQ2hlY2sgdG8gc2VsZWN0IHRvcCByYXRlZCBwb3N0cy4nLCAnbWFzdmlkZW9zJyl9XG4gICAgICAgICAgICAgICAgICAgIGNoZWNrZWQ9eyB0b3BfcmF0ZWQgfVxuICAgICAgICAgICAgICAgICAgICBvbkNoYW5nZT17IHRoaXMub25DaGFuZ2VUb3BSYXRlZCB9XG4gICAgICAgICAgICAgICAgLz5cbiAgICAgICAgICAgICAgICApIDogJycgfVxuICAgICAgICAgICAgPC9kaXY+XG4gICAgICAgICk7XG4gICAgfVxufSIsImltcG9ydCB7IEl0ZW1MaXN0IH0gZnJvbSBcIi4vSXRlbUxpc3RcIjtcbmltcG9ydCAqIGFzIGFwaSBmcm9tICcuLi91dGlscy9hcGknO1xuaW1wb3J0IHsgdW5pcXVlQnlJZCwgZGVib3VuY2UgfSBmcm9tICcuLi91dGlscy91c2VmdWwtZnVuY3MnO1xuXG5jb25zdCB7IF9fIH0gPSB3cC5pMThuO1xuY29uc3QgeyBJY29uIH0gPSB3cC5jb21wb25lbnRzO1xuY29uc3QgeyBDb21wb25lbnQgfSA9IHdwLmVsZW1lbnQ7XG5cbi8qKlxuICogVGVybVNlbGVjdG9yIENvbXBvbmVudFxuICovXG5leHBvcnQgY2xhc3MgVGVybVNlbGVjdG9yIGV4dGVuZHMgQ29tcG9uZW50IHtcbiAgICAvKipcbiAgICAgKiBDb25zdHJ1Y3RvciBmb3IgVGVybVNlbGVjdG9yIENvbXBvbmVudC5cbiAgICAgKiBTZXRzIHVwIHN0YXRlLCBhbmQgY3JlYXRlcyBiaW5kaW5ncyBmb3IgZnVuY3Rpb25zLlxuICAgICAqIEBwYXJhbSBvYmplY3QgcHJvcHMgLSBjdXJyZW50IGNvbXBvbmVudCBwcm9wZXJ0aWVzLlxuICAgICAqL1xuICAgIGNvbnN0cnVjdG9yKHByb3BzKSB7XG4gICAgICAgIHN1cGVyKC4uLmFyZ3VtZW50cyk7XG4gICAgICAgIHRoaXMucHJvcHMgPSBwcm9wcztcblxuICAgICAgICB0aGlzLnN0YXRlID0ge1xuICAgICAgICAgICAgdGVybXM6IFtdLFxuICAgICAgICAgICAgbG9hZGluZzogZmFsc2UsXG4gICAgICAgICAgICB0eXBlOiBwcm9wcy5wb3N0VHlwZSB8fCAncG9zdCcsXG4gICAgICAgICAgICB0YXhvbm9teTogcHJvcHMudGF4b25vbXkgfHwgJ2NhdGVnb3J5JyxcbiAgICAgICAgICAgIHRheG9ub21pZXM6IFtdLFxuICAgICAgICAgICAgZmlsdGVyOiAnJyxcbiAgICAgICAgICAgIGZpbHRlckxvYWRpbmc6IGZhbHNlLFxuICAgICAgICAgICAgZmlsdGVyVGVybXM6IFtdLFxuICAgICAgICAgICAgaW5pdGlhbExvYWRpbmc6IGZhbHNlLFxuICAgICAgICB9O1xuXG4gICAgICAgIHRoaXMuYWRkVGVybSA9IHRoaXMuYWRkVGVybS5iaW5kKHRoaXMpO1xuICAgICAgICB0aGlzLnJlbW92ZVRlcm0gPSB0aGlzLnJlbW92ZVRlcm0uYmluZCh0aGlzKTtcbiAgICAgICAgdGhpcy5oYW5kbGVJbnB1dEZpbHRlckNoYW5nZSA9IHRoaXMuaGFuZGxlSW5wdXRGaWx0ZXJDaGFuZ2UuYmluZCh0aGlzKTtcbiAgICAgICAgdGhpcy5kb1Rlcm1GaWx0ZXIgPSBkZWJvdW5jZSh0aGlzLmRvVGVybUZpbHRlci5iaW5kKHRoaXMpLCAzMDApO1xuICAgIH1cblxuICAgIC8qKlxuICAgICAqIFdoZW4gdGhlIGNvbXBvbmVudCBtb3VudHMgaXQgY2FsbHMgdGhpcyBmdW5jdGlvbi5cbiAgICAgKiBGZXRjaGVzIHRlcm1zIHRheG9ub21pZXMsIHNlbGVjdGVkIHRlcm1zIHRoZW4gbWFrZXMgZmlyc3QgY2FsbCBmb3IgdGVybXNcbiAgICAgKi9cbiAgICBjb21wb25lbnREaWRNb3VudCgpIHtcbiAgICAgICAgdGhpcy5zZXRTdGF0ZSh7XG4gICAgICAgICAgICBpbml0aWFsTG9hZGluZzogdHJ1ZSxcbiAgICAgICAgfSk7XG5cbiAgICAgICAgYXBpLmdldFRheG9ub21pZXMoIHsgdHlwZTogdGhpcy5zdGF0ZS50eXBlIH0gKVxuICAgICAgICAgICAgLnRoZW4oKCByZXNwb25zZSApID0+IHtcbiAgICAgICAgICAgICAgICB0aGlzLnNldFN0YXRlKHtcbiAgICAgICAgICAgICAgICAgICAgdGF4b25vbWllczogcmVzcG9uc2VcbiAgICAgICAgICAgICAgICB9LCAoKSA9PiB7XG4gICAgICAgICAgICAgICAgICAgIHRoaXMucmV0cmlldmVTZWxlY3RlZFRlcm1zKClcbiAgICAgICAgICAgICAgICAgICAgICAgIC50aGVuKCgpID0+IHtcbiAgICAgICAgICAgICAgICAgICAgICAgICAgICB0aGlzLnNldFN0YXRlKHtcbiAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgaW5pdGlhbExvYWRpbmc6IGZhbHNlLFxuICAgICAgICAgICAgICAgICAgICAgICAgICAgIH0pO1xuICAgICAgICAgICAgICAgICAgICAgICAgfSlcbiAgICAgICAgICAgICAgICB9KTtcbiAgICAgICAgICAgIH0pO1xuICAgIH1cblxuICAgIC8qKlxuICAgICAqIEdldFRlcm1zIHdyYXBwZXIsIGJ1aWxkcyB0aGUgcmVxdWVzdCBhcmd1bWVudCBiYXNlZCBzdGF0ZSBhbmQgcGFyYW1ldGVycyBwYXNzZWQvXG4gICAgICogQHBhcmFtIHtvYmplY3R9IGFyZ3MgLSBkZXNpcmVkIGFyZ3VtZW50cyAoY2FuIGJlIGVtcHR5KS5cbiAgICAgKiBAcmV0dXJucyB7UHJvbWlzZTxUPn1cbiAgICAgKi9cbiAgICBnZXRUZXJtcyhhcmdzID0ge30pIHtcbiAgICAgICAgY29uc3QgeyBzZWxlY3RlZFRlcm1JZHMgfSA9IHRoaXMucHJvcHM7XG5cbiAgICAgICAgY29uc3QgZGVmYXVsdEFyZ3MgPSB7XG4gICAgICAgICAgICBwZXJfcGFnZTogMTAsXG4gICAgICAgICAgICB0eXBlOiB0aGlzLnN0YXRlLnR5cGUsXG4gICAgICAgICAgICB0YXhvbm9teTogdGhpcy5zdGF0ZS50YXhvbm9teSxcbiAgICAgICAgICAgIHNlYXJjaDogdGhpcy5zdGF0ZS5maWx0ZXIsXG4gICAgICAgIH07XG5cbiAgICAgICAgY29uc3QgcmVxdWVzdEFyZ3VtZW50cyA9IHtcbiAgICAgICAgICAgIC4uLmRlZmF1bHRBcmdzLFxuICAgICAgICAgICAgLi4uYXJnc1xuICAgICAgICB9O1xuXG4gICAgICAgIHJlcXVlc3RBcmd1bWVudHMucmVzdEJhc2UgPSB0aGlzLnN0YXRlLnRheG9ub21pZXNbdGhpcy5zdGF0ZS50YXhvbm9teV0ucmVzdF9iYXNlO1xuXG4gICAgICAgIHJldHVybiBhcGkuZ2V0VGVybXMocmVxdWVzdEFyZ3VtZW50cylcbiAgICAgICAgICAgIC50aGVuKHJlc3BvbnNlID0+IHtcbiAgICAgICAgICAgICAgICBpZiAocmVxdWVzdEFyZ3VtZW50cy5zZWFyY2gpIHtcbiAgICAgICAgICAgICAgICAgICAgdGhpcy5zZXRTdGF0ZSh7XG4gICAgICAgICAgICAgICAgICAgICAgICBmaWx0ZXJUZXJtczogcmVzcG9uc2UuZmlsdGVyKCh7IGlkIH0pID0+IHNlbGVjdGVkVGVybUlkcy5pbmRleE9mKGlkKSA9PT0gLTEpLFxuICAgICAgICAgICAgICAgICAgICB9KTtcblxuICAgICAgICAgICAgICAgICAgICByZXR1cm4gcmVzcG9uc2U7XG4gICAgICAgICAgICAgICAgfVxuXG4gICAgICAgICAgICAgICAgdGhpcy5zZXRTdGF0ZSh7XG4gICAgICAgICAgICAgICAgICAgIHRlcm1zOiB1bmlxdWVCeUlkKFsuLi50aGlzLnN0YXRlLnRlcm1zLCAuLi5yZXNwb25zZV0pLFxuICAgICAgICAgICAgICAgIH0pO1xuXG4gICAgICAgICAgICAgICAgLy8gcmV0dXJuIHJlc3BvbnNlIHRvIGNvbnRpbnVlIHRoZSBjaGFpblxuICAgICAgICAgICAgICAgIHJldHVybiByZXNwb25zZTtcbiAgICAgICAgICAgIH0pO1xuICAgIH1cblxuICAgIC8qKlxuICAgICAqIEdldHMgdGhlIHNlbGVjdGVkIHRlcm1zIGJ5IGlkIGZyb20gdGhlIGB0ZXJtc2Agc3RhdGUgb2JqZWN0IGFuZCBzb3J0cyB0aGVtIGJ5IHRoZWlyIHBvc2l0aW9uIGluIHRoZSBzZWxlY3RlZCBhcnJheS5cbiAgICAgKiBAcmV0dXJucyBBcnJheSBvZiBvYmplY3RzLlxuICAgICAqL1xuICAgIGdldFNlbGVjdGVkVGVybXMoKSB7XG4gICAgICAgIGNvbnN0IHsgc2VsZWN0ZWRUZXJtSWRzIH0gPSB0aGlzLnByb3BzO1xuICAgICAgICByZXR1cm4gdGhpcy5zdGF0ZS50ZXJtc1xuICAgICAgICAgICAgLmZpbHRlcigoeyBpZCB9KSA9PiBzZWxlY3RlZFRlcm1JZHMuaW5kZXhPZihpZCkgIT09IC0xKVxuICAgICAgICAgICAgLnNvcnQoKGEsIGIpID0+IHtcbiAgICAgICAgICAgICAgICBjb25zdCBhSW5kZXggPSB0aGlzLnByb3BzLnNlbGVjdGVkVGVybUlkcy5pbmRleE9mKGEuaWQpO1xuICAgICAgICAgICAgICAgIGNvbnN0IGJJbmRleCA9IHRoaXMucHJvcHMuc2VsZWN0ZWRUZXJtSWRzLmluZGV4T2YoYi5pZCk7XG5cbiAgICAgICAgICAgICAgICBpZiAoYUluZGV4ID4gYkluZGV4KSB7XG4gICAgICAgICAgICAgICAgICAgIHJldHVybiAxO1xuICAgICAgICAgICAgICAgIH1cblxuICAgICAgICAgICAgICAgIGlmIChhSW5kZXggPCBiSW5kZXgpIHtcbiAgICAgICAgICAgICAgICAgICAgcmV0dXJuIC0xO1xuICAgICAgICAgICAgICAgIH1cblxuICAgICAgICAgICAgICAgIHJldHVybiAwO1xuICAgICAgICAgICAgfSk7XG4gICAgfVxuXG4gICAgLyoqXG4gICAgICogTWFrZXMgdGhlIG5lY2Vzc2FyeSBhcGkgY2FsbHMgdG8gZmV0Y2ggdGhlIHNlbGVjdGVkIHRlcm1zIGFuZCByZXR1cm5zIGEgcHJvbWlzZS5cbiAgICAgKiBAcmV0dXJucyB7Kn1cbiAgICAgKi9cbiAgICByZXRyaWV2ZVNlbGVjdGVkVGVybXMoKSB7XG4gICAgICAgIGNvbnN0IHsgdGVybVR5cGUsIHNlbGVjdGVkVGVybUlkcyB9ID0gdGhpcy5wcm9wcztcbiAgICAgICAgY29uc3QgeyB0YXhvbm9taWVzIH0gPSB0aGlzLnN0YXRlO1xuXG4gICAgICAgIGlmICggc2VsZWN0ZWRUZXJtSWRzICYmICFzZWxlY3RlZFRlcm1JZHMubGVuZ3RoID4gMCApIHtcbiAgICAgICAgICAgIC8vIHJldHVybiBhIGZha2UgcHJvbWlzZSB0aGF0IGF1dG8gcmVzb2x2ZXMuXG4gICAgICAgICAgICByZXR1cm4gbmV3IFByb21pc2UoKHJlc29sdmUpID0+IHJlc29sdmUoKSk7XG4gICAgICAgIH1cblxuICAgICAgICByZXR1cm4gdGhpcy5nZXRUZXJtcyh7XG4gICAgICAgICAgICBpbmNsdWRlOiB0aGlzLnByb3BzLnNlbGVjdGVkVGVybUlkcy5qb2luKCcsJyksXG4gICAgICAgICAgICBwZXJfcGFnZTogMTAwLFxuICAgICAgICAgICAgdGVybVR5cGVcbiAgICAgICAgfSk7XG4gICAgfVxuXG4gICAgLyoqXG4gICAgICogQWRkcyBkZXNpcmVkIHRlcm0gaWQgdG8gdGhlIHNlbGVjdGVkVGVybUlkcyBMaXN0XG4gICAgICogQHBhcmFtIHtJbnRlZ2VyfSB0ZXJtX2lkXG4gICAgICovXG4gICAgYWRkVGVybSh0ZXJtX2lkKSB7XG4gICAgICAgIGlmICh0aGlzLnN0YXRlLmZpbHRlcikge1xuICAgICAgICAgICAgY29uc3QgdGVybSA9IHRoaXMuc3RhdGUuZmlsdGVyVGVybXMuZmlsdGVyKHAgPT4gcC5pZCA9PT0gdGVybV9pZCk7XG4gICAgICAgICAgICBjb25zdCB0ZXJtcyA9IHVuaXF1ZUJ5SWQoW1xuICAgICAgICAgICAgICAgIC4uLnRoaXMuc3RhdGUudGVybXMsXG4gICAgICAgICAgICAgICAgLi4udGVybVxuICAgICAgICAgICAgXSk7XG5cbiAgICAgICAgICAgIHRoaXMuc2V0U3RhdGUoe1xuICAgICAgICAgICAgICAgIHRlcm1zXG4gICAgICAgICAgICB9KTtcbiAgICAgICAgfVxuXG4gICAgICAgIHRoaXMucHJvcHMudXBkYXRlU2VsZWN0ZWRUZXJtSWRzKFtcbiAgICAgICAgICAgIC4uLnRoaXMucHJvcHMuc2VsZWN0ZWRUZXJtSWRzLFxuICAgICAgICAgICAgdGVybV9pZFxuICAgICAgICBdKTtcbiAgICB9XG5cbiAgICAvKipcbiAgICAgKiBSZW1vdmVzIGRlc2lyZWQgdGVybSBpZCB0byB0aGUgc2VsZWN0ZWRUZXJtSWRzIExpc3RcbiAgICAgKiBAcGFyYW0ge0ludGVnZXJ9IHRlcm1faWRcbiAgICAgKi9cbiAgICByZW1vdmVUZXJtKHRlcm1faWQpIHtcbiAgICAgICAgdGhpcy5wcm9wcy51cGRhdGVTZWxlY3RlZFRlcm1JZHMoW1xuICAgICAgICAgICAgLi4udGhpcy5wcm9wcy5zZWxlY3RlZFRlcm1JZHNcbiAgICAgICAgXS5maWx0ZXIoaWQgPT4gaWQgIT09IHRlcm1faWQpKTtcbiAgICB9XG5cbiAgICAvKipcbiAgICAgKiBIYW5kbGVzIHRoZSBzZWFyY2ggYm94IGlucHV0IHZhbHVlXG4gICAgICogQHBhcmFtIHN0cmluZyB0eXBlIC0gY29tZXMgZnJvbSB0aGUgZXZlbnQgb2JqZWN0IHRhcmdldC5cbiAgICAgKi9cbiAgICBoYW5kbGVJbnB1dEZpbHRlckNoYW5nZSh7IHRhcmdldDogeyB2YWx1ZTpmaWx0ZXIgPSAnJyB9ID0ge30gfSA9IHt9KSB7XG4gICAgICAgIHRoaXMuc2V0U3RhdGUoe1xuICAgICAgICAgICAgZmlsdGVyXG4gICAgICAgIH0sICgpID0+IHtcbiAgICAgICAgICAgIGlmICghZmlsdGVyKSB7XG4gICAgICAgICAgICAgICAgLy8gcmVtb3ZlIGZpbHRlcmVkIHRlcm1zXG4gICAgICAgICAgICAgICAgcmV0dXJuIHRoaXMuc2V0U3RhdGUoeyBmaWx0ZXJlZFRlcm1zOiBbXSwgZmlsdGVyaW5nOiBmYWxzZSB9KTtcbiAgICAgICAgICAgIH1cblxuICAgICAgICAgICAgdGhpcy5kb1Rlcm1GaWx0ZXIoKTtcbiAgICAgICAgfSlcbiAgICB9XG5cbiAgICAvKipcbiAgICAgKiBBY3R1YWwgYXBpIGNhbGwgZm9yIHNlYXJjaGluZyBmb3IgcXVlcnksIHRoaXMgZnVuY3Rpb24gaXMgZGVib3VuY2VkIGluIGNvbnN0cnVjdG9yLlxuICAgICAqL1xuICAgIGRvVGVybUZpbHRlcigpIHtcbiAgICAgICAgY29uc3QgeyBmaWx0ZXIgPSAnJyB9ID0gdGhpcy5zdGF0ZTtcblxuICAgICAgICBpZiAoIWZpbHRlcikge1xuICAgICAgICAgICAgcmV0dXJuO1xuICAgICAgICB9XG5cbiAgICAgICAgdGhpcy5zZXRTdGF0ZSh7XG4gICAgICAgICAgICBmaWx0ZXJpbmc6IHRydWUsXG4gICAgICAgICAgICBmaWx0ZXJMb2FkaW5nOiB0cnVlXG4gICAgICAgIH0pO1xuXG4gICAgICAgIHRoaXMuZ2V0VGVybXMoKVxuICAgICAgICAgICAgLnRoZW4oKCkgPT4ge1xuICAgICAgICAgICAgICAgIHRoaXMuc2V0U3RhdGUoe1xuICAgICAgICAgICAgICAgICAgICBmaWx0ZXJMb2FkaW5nOiBmYWxzZVxuICAgICAgICAgICAgICAgIH0pO1xuICAgICAgICAgICAgfSk7XG4gICAgfVxuXG4gICAgLyoqXG4gICAgICogUmVuZGVycyB0aGUgVGVybVNlbGVjdG9yIGNvbXBvbmVudC5cbiAgICAgKi9cbiAgICByZW5kZXIoKSB7XG4gICAgICAgIGNvbnN0IHsgdGl0bGUgPSBfXygnU2VhcmNoIFRlcm0nLCAnbWFzdmlkZW9zJykgfSA9IHRoaXMucHJvcHM7XG4gICAgICAgIGNvbnN0IGlzRmlsdGVyZWQgPSB0aGlzLnN0YXRlLmZpbHRlcmluZztcbiAgICAgICAgY29uc3QgdGVybUxpc3QgPSBpc0ZpbHRlcmVkICYmICF0aGlzLnN0YXRlLmZpbHRlckxvYWRpbmcgPyB0aGlzLnN0YXRlLmZpbHRlclRlcm1zIDogW107XG4gICAgICAgIGNvbnN0IFNlbGVjdGVkVGVybUxpc3QgID0gdGhpcy5nZXRTZWxlY3RlZFRlcm1zKCk7XG5cbiAgICAgICAgY29uc3QgYWRkSWNvbiA9IDxJY29uIGljb249XCJwbHVzXCIgLz47XG4gICAgICAgIGNvbnN0IHJlbW92ZUljb24gPSA8SWNvbiBpY29uPVwibWludXNcIiAvPjtcblxuICAgICAgICBjb25zdCBzZWFyY2hpbnB1dHVuaXF1ZUlkID0gJ3NlYXJjaGlucHV0LScgKyBNYXRoLnJhbmRvbSgpLnRvU3RyaW5nKDM2KS5zdWJzdHIoMiwgMTYpO1xuXG4gICAgICAgIHJldHVybiAoXG4gICAgICAgICAgICA8ZGl2IGNsYXNzTmFtZT1cImNvbXBvbmVudHMtYmFzZS1jb250cm9sIGNvbXBvbmVudHMtdGVybS1zZWxlY3RvclwiPlxuICAgICAgICAgICAgICAgIDxkaXYgY2xhc3NOYW1lPVwiY29tcG9uZW50cy1iYXNlLWNvbnRyb2xfX2ZpZWxkLS1zZWxlY3RlZFwiPlxuICAgICAgICAgICAgICAgICAgICA8aDI+eyB0aXRsZSB9PC9oMj5cbiAgICAgICAgICAgICAgICAgICAgPEl0ZW1MaXN0XG4gICAgICAgICAgICAgICAgICAgICAgICBpdGVtcz17U2VsZWN0ZWRUZXJtTGlzdH1cbiAgICAgICAgICAgICAgICAgICAgICAgIGxvYWRpbmc9e3RoaXMuc3RhdGUuaW5pdGlhbExvYWRpbmd9XG4gICAgICAgICAgICAgICAgICAgICAgICBhY3Rpb249e3RoaXMucmVtb3ZlVGVybX1cbiAgICAgICAgICAgICAgICAgICAgICAgIGljb249e3JlbW92ZUljb259XG4gICAgICAgICAgICAgICAgICAgIC8+XG4gICAgICAgICAgICAgICAgPC9kaXY+XG4gICAgICAgICAgICAgICAgPGRpdiBjbGFzc05hbWU9XCJjb21wb25lbnRzLWJhc2UtY29udHJvbF9fZmllbGRcIj5cbiAgICAgICAgICAgICAgICAgICAgPGxhYmVsIGh0bWxGb3I9e3NlYXJjaGlucHV0dW5pcXVlSWR9IGNsYXNzTmFtZT1cImNvbXBvbmVudHMtYmFzZS1jb250cm9sX19sYWJlbFwiPlxuICAgICAgICAgICAgICAgICAgICAgICAgPEljb24gaWNvbj1cInNlYXJjaFwiIC8+XG4gICAgICAgICAgICAgICAgICAgIDwvbGFiZWw+XG4gICAgICAgICAgICAgICAgICAgIDxpbnB1dFxuICAgICAgICAgICAgICAgICAgICAgICAgY2xhc3NOYW1lPVwiY29tcG9uZW50cy10ZXh0LWNvbnRyb2xfX2lucHV0XCJcbiAgICAgICAgICAgICAgICAgICAgICAgIGlkPXtzZWFyY2hpbnB1dHVuaXF1ZUlkfVxuICAgICAgICAgICAgICAgICAgICAgICAgdHlwZT1cInNlYXJjaFwiXG4gICAgICAgICAgICAgICAgICAgICAgICBwbGFjZWhvbGRlcj17X18oJ1BsZWFzZSBlbnRlciB5b3VyIHNlYXJjaCBxdWVyeS4uLicsICdtYXN2aWRlb3MnKX1cbiAgICAgICAgICAgICAgICAgICAgICAgIHZhbHVlPXt0aGlzLnN0YXRlLmZpbHRlcn1cbiAgICAgICAgICAgICAgICAgICAgICAgIG9uQ2hhbmdlPXt0aGlzLmhhbmRsZUlucHV0RmlsdGVyQ2hhbmdlfVxuICAgICAgICAgICAgICAgICAgICAvPlxuICAgICAgICAgICAgICAgICAgICA8SXRlbUxpc3RcbiAgICAgICAgICAgICAgICAgICAgICAgIGl0ZW1zPXt0ZXJtTGlzdH1cbiAgICAgICAgICAgICAgICAgICAgICAgIGxvYWRpbmc9e3RoaXMuc3RhdGUuaW5pdGlhbExvYWRpbmd8fHRoaXMuc3RhdGUubG9hZGluZ3x8dGhpcy5zdGF0ZS5maWx0ZXJMb2FkaW5nfVxuICAgICAgICAgICAgICAgICAgICAgICAgZmlsdGVyZWQ9e2lzRmlsdGVyZWR9XG4gICAgICAgICAgICAgICAgICAgICAgICBhY3Rpb249e3RoaXMuYWRkVGVybX1cbiAgICAgICAgICAgICAgICAgICAgICAgIGljb249e2FkZEljb259XG4gICAgICAgICAgICAgICAgICAgIC8+XG4gICAgICAgICAgICAgICAgPC9kaXY+XG4gICAgICAgICAgICA8L2Rpdj5cbiAgICAgICAgKTtcbiAgICB9XG59IiwiY29uc3QgeyBhcGlGZXRjaCB9ID0gd3A7XG5cbi8qKlxuICogTWFrZXMgYSBnZXQgcmVxdWVzdCB0byB0aGUgUG9zdFR5cGVzIGVuZHBvaW50LlxuICpcbiAqIEByZXR1cm5zIHtQcm9taXNlPGFueT59XG4gKi9cbmV4cG9ydCBjb25zdCBnZXRQb3N0VHlwZXMgPSAoKSA9PiB7XG4gICAgcmV0dXJuIGFwaUZldGNoKCB7IHBhdGg6ICcvd3AvdjIvdHlwZXMnIH0gKTtcbn07XG5cbi8qKlxuICogTWFrZXMgYSBnZXQgcmVxdWVzdCB0byB0aGUgZGVzaXJlZCBwb3N0IHR5cGUgYW5kIGJ1aWxkcyB0aGUgcXVlcnkgc3RyaW5nIGJhc2VkIG9uIGFuIG9iamVjdC5cbiAqXG4gKiBAcGFyYW0ge3N0cmluZ3xib29sZWFufSByZXN0QmFzZSAtIHJlc3QgYmFzZSBmb3IgdGhlIHF1ZXJ5LlxuICogQHBhcmFtIHtvYmplY3R9IGFyZ3NcbiAqIEByZXR1cm5zIHtQcm9taXNlPGFueT59XG4gKi9cbmV4cG9ydCBjb25zdCBnZXRQb3N0cyA9ICh7IHJlc3RCYXNlID0gZmFsc2UsIC4uLmFyZ3MgfSkgPT4ge1xuICAgIGNvbnN0IHF1ZXJ5U3RyaW5nID0gT2JqZWN0LmtleXMoYXJncykubWFwKGFyZyA9PiBgJHthcmd9PSR7YXJnc1thcmddfWApLmpvaW4oJyYnKTtcblxuICAgIGxldCBwYXRoID0gYC93cC92Mi8ke3Jlc3RCYXNlfT8ke3F1ZXJ5U3RyaW5nfSZfZW1iZWRgO1xuICAgIHJldHVybiBhcGlGZXRjaCggeyBwYXRoOiBwYXRoIH0gKTtcbn07XG5cbi8qKlxuICogTWFrZXMgYSBnZXQgcmVxdWVzdCB0byB0aGUgUG9zdFR5cGUgVGF4b25vbWllcyBlbmRwb2ludC5cbiAqXG4gKiBAcmV0dXJucyB7UHJvbWlzZTxhbnk+fVxuICovXG5leHBvcnQgY29uc3QgZ2V0VGF4b25vbWllcyA9ICh7IC4uLmFyZ3MgfSkgPT4ge1xuICAgIGNvbnN0IHF1ZXJ5U3RyaW5nID0gT2JqZWN0LmtleXMoYXJncykubWFwKGFyZyA9PiBgJHthcmd9PSR7YXJnc1thcmddfWApLmpvaW4oJyYnKTtcblxuICAgIGxldCBwYXRoID0gYC93cC92Mi90YXhvbm9taWVzPyR7cXVlcnlTdHJpbmd9Jl9lbWJlZGA7XG4gICAgcmV0dXJuIGFwaUZldGNoKCB7IHBhdGg6IHBhdGggfSApO1xufTtcblxuLyoqXG4gKiBNYWtlcyBhIGdldCByZXF1ZXN0IHRvIHRoZSBkZXNpcmVkIHBvc3QgdHlwZSBhbmQgYnVpbGRzIHRoZSBxdWVyeSBzdHJpbmcgYmFzZWQgb24gYW4gb2JqZWN0LlxuICpcbiAqIEBwYXJhbSB7c3RyaW5nfGJvb2xlYW59IHJlc3RCYXNlIC0gcmVzdCBiYXNlIGZvciB0aGUgcXVlcnkuXG4gKiBAcGFyYW0ge29iamVjdH0gYXJnc1xuICogQHJldHVybnMge1Byb21pc2U8YW55Pn1cbiAqL1xuZXhwb3J0IGNvbnN0IGdldFRlcm1zID0gKHsgcmVzdEJhc2UgPSBmYWxzZSwgLi4uYXJncyB9KSA9PiB7XG4gICAgY29uc3QgcXVlcnlTdHJpbmcgPSBPYmplY3Qua2V5cyhhcmdzKS5tYXAoYXJnID0+IGAke2FyZ309JHthcmdzW2FyZ119YCkuam9pbignJicpO1xuXG4gICAgbGV0IHBhdGggPSBgL3dwL3YyLyR7cmVzdEJhc2V9PyR7cXVlcnlTdHJpbmd9Jl9lbWJlZGA7XG4gICAgcmV0dXJuIGFwaUZldGNoKCB7IHBhdGg6IHBhdGggfSApO1xufTsiLCIvKipcbiAqIFJldHVybnMgYSB1bmlxdWUgYXJyYXkgb2Ygb2JqZWN0cyBiYXNlZCBvbiBhIGRlc2lyZWQga2V5LlxuICogQHBhcmFtIHthcnJheX0gYXJyIC0gYXJyYXkgb2Ygb2JqZWN0cy5cbiAqIEBwYXJhbSB7c3RyaW5nfGludH0ga2V5IC0ga2V5IHRvIGZpbHRlciBvYmplY3RzIGJ5XG4gKi9cbmV4cG9ydCBjb25zdCB1bmlxdWVCeSA9IChhcnIsIGtleSkgPT4ge1xuICAgIGxldCBrZXlzID0gW107XG4gICAgcmV0dXJuIGFyci5maWx0ZXIoaXRlbSA9PiB7XG4gICAgICAgIGlmIChrZXlzLmluZGV4T2YoaXRlbVtrZXldKSAhPT0gLTEpIHtcbiAgICAgICAgICAgIHJldHVybiBmYWxzZTtcbiAgICAgICAgfVxuXG4gICAgICAgIHJldHVybiBrZXlzLnB1c2goaXRlbVtrZXldKTtcbiAgICB9KTtcbn07XG5cbi8qKlxuICogUmV0dXJucyBhIHVuaXF1ZSBhcnJheSBvZiBvYmplY3RzIGJhc2VkIG9uIHRoZSBpZCBwcm9wZXJ0eS5cbiAqIEBwYXJhbSB7YXJyYXl9IGFyciAtIGFycmF5IG9mIG9iamVjdHMgdG8gZmlsdGVyLlxuICogQHJldHVybnMgeyp9XG4gKi9cbmV4cG9ydCBjb25zdCB1bmlxdWVCeUlkID0gYXJyID0+IHVuaXF1ZUJ5KGFyciwgJ2lkJyk7XG5cbi8qKlxuICogRGVib3VuY2UgYSBmdW5jdGlvbiBieSBsaW1pdGluZyBob3cgb2Z0ZW4gaXQgY2FuIHJ1bi5cbiAqIEBwYXJhbSB7ZnVuY3Rpb259IGZ1bmMgLSBjYWxsYmFjayBmdW5jdGlvblxuICogQHBhcmFtIHtJbnRlZ2VyfSB3YWl0IC0gVGltZSBpbiBtaWxsaXNlY29uZHMgaG93IGxvbmcgaXQgc2hvdWxkIHdhaXQuXG4gKiBAcmV0dXJucyB7RnVuY3Rpb259XG4gKi9cbmV4cG9ydCBjb25zdCBkZWJvdW5jZSA9IChmdW5jLCB3YWl0KSA9PiB7XG4gICAgbGV0IHRpbWVvdXQgPSBudWxsO1xuXG4gICAgcmV0dXJuIGZ1bmN0aW9uICgpIHtcbiAgICAgICAgY29uc3QgY29udGV4dCA9IHRoaXM7XG4gICAgICAgIGNvbnN0IGFyZ3MgPSBhcmd1bWVudHM7XG5cbiAgICAgICAgY29uc3QgbGF0ZXIgPSAoKSA9PiB7XG4gICAgICAgICAgICBmdW5jLmFwcGx5KGNvbnRleHQsIGFyZ3MpO1xuICAgICAgICB9O1xuXG4gICAgICAgIGNsZWFyVGltZW91dCh0aW1lb3V0KTtcbiAgICAgICAgdGltZW91dCA9IHNldFRpbWVvdXQobGF0ZXIsIHdhaXQpO1xuICAgIH1cbn07Il19
