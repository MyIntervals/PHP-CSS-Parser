# PHP CSS Parser

[![Build Status](https://github.com/MyIntervals/PHP-CSS-Parser/actions/workflows/ci.yml/badge.svg?branch=main)](https://github.com/MyIntervals/PHP-CSS-Parser/actions/)
[![Coverage Status](https://coveralls.io/repos/github/MyIntervals/PHP-CSS-Parser/badge.svg?branch=main)](https://coveralls.io/github/MyIntervals/PHP-CSS-Parser?branch=main)

A parser for CSS files written in PHP. It extracts CSS into a data structure,
allows you to manipulate that structure, and outputs optimized CSS.

## Usage

### Installation using Composer

```bash
composer require sabberworm/php-css-parser
```

### Extraction

To use the CSS Parser, create a new instance. The constructor takes the
following form:

```php
new \Sabberworm\CSS\Parser($css);
```

For example, to read a file, do the following:

```php
$parser = new \Sabberworm\CSS\Parser(file_get_contents('somefile.css'));
$cssDocument = $parser->parse();
```

You can manipulate the resulting CSS document structure before outputting it.

### Options

#### Charset

The charset option is used only if the CSS file does not contain an `@charset`
declaration. UTF-8 is the default, so you don't need a settings object unless
you want to change the charset.

```php
$settings = \Sabberworm\CSS\Settings::create()
    ->withDefaultCharset('windows-1252');
$parser = new \Sabberworm\CSS\Parser($css, $settings);
```

#### Strict parsing

To make the parser throw an exception when it encounters invalid or unknown
constructs instead of ignoring them and continuing to parse, supply a
`\Sabberworm\CSS\Settings` object configured as follows:

```php
$parser = new \Sabberworm\CSS\Parser(
    file_get_contents('somefile.css'),
    \Sabberworm\CSS\Settings::create()->beStrict()
);
```

Note that this will also disable a workaround for parsing the unquoted form of
the legacy IE-specific `filter` rule.

#### Disable multibyte functions

To achieve faster parsing, you can have PHP-CSS-Parser use regular string
functions instead of `mb_*` functions. This should work fine in most cases,
including for UTF-8 files, because all the multibyte characters are in string
literals. Still, we don't recommend using this with input you don't control, as
it has not been thoroughly tested.

```php
$settings = \Sabberworm\CSS\Settings::create()->withMultibyteSupport(false);
$parser = new \Sabberworm\CSS\Parser($css, $settings);
```

### Manipulation

The resulting data structure consists mainly of five basic types: `CSSList`,
`RuleSet`, `Declaration`, `Selector`, and `Value`. Two additional types,
`Import` and `Charset`, are also used, though you won't use them often.

#### CSSList

`CSSList` represents a generic CSS container, most likely containing declaration
blocks (rule sets with a selector), but it may also contain at-rules, charset
declarations, etc.

To access the items stored in a `CSSList`, such as the document returned by
`$parser->parse()`, call `getContents()` and iterate over the returned
collection. Use `instanceof` to check whether each item is another `CSSList`, a
`RuleSet`, an `Import`, or a `Charset`.

To append a new item (such as a selector or media query) to an existing
`CSSList`, construct an instance of the appropriate class and pass it to the
`append($oItem)` method.

#### RuleSet

`RuleSet` is a container for individual property declarations. The most common
form of a rule set is one constrained by a selector. The following concrete
subtypes exist:

* `AtRuleSet` – for generic at-rules that are not covered by specific classes,
  such as `@font-face` (but not `@import`, `@charset`, or `@media`).
* `DeclarationBlock` – a `RuleSet` constrained by a `Selector`. It contains an
  array of selector objects (comma-separated in the CSS) and the rules applied
  to matching elements.

A `CSSList` can contain other `CSSList`s, `Import`s, and a `Charset`, while a
`RuleSet` can contain only `Declaration`s.

If you want to manipulate a `RuleSet`, use the methods `addDeclaration()`,
`getDeclarations()` and `removeDeclaration()` (which accepts either a
`Declaration` or a declaration property name; optionally suffixed by a dash to
remove all related declarations).

#### Declaration

Each `Declaration` has a string key (the property name) and a `Value`.

#### Value

`Value` is an abstract class that only defines the `render` method. The concrete
subclasses for atomic value types are:

* `Size` – consists of a numeric `size` value and a unit.
* `Color` – accepts colors in hexadecimal notation (`#rrggbb` or `#rgb`) or CSS
  function notation. It stores color components in an array such as
  `('s' => val1, 'c' => val2, 'h' => val3, …)` and renders them as a CSS color
  function.
* `CSSString` – wraps quoted strings to distinguish them from keywords and
  always renders them with double quotes.
* `URL` – represents URLs in CSS and always renders them in `URL("")` notation.

There is another abstract subclass of `Value`, `ValueList`. A `ValueList`
represents a list of `Value`s separated by a delimiter (usually a comma,
whitespace, or `/`).

There are two types of `ValueList`s:

* `RuleValueList` – The default type, used to represent multivalued rules such
  as `font: bold 12px/3 Helvetica, Verdana, sans-serif;`. The value consists of
  whitespace-separated components: the keyword `bold`, a slash-separated list
  (`12px/3`), and a comma-separated list (`Helvetica, Verdana, sans-serif`).
* `CSSFunction` – A special kind of value that also contains a function name;
  its values are the function's arguments. It also handles equals-sign-separated
  argument lists such as `filter: alpha(opacity=90);`.

#### Convenience methods

There are a few convenience methods on `Document` that make it easier to find,
manipulate, and delete rules:

* `getAllDeclarationBlocks()` – returns all declaration blocks, no matter how
  deeply nested the selectors are. It is also available as `getAllSelectors()`.
* `getAllRuleSets()` – returns all rule sets, no matter how deeply nested they
  are.
* `getAllValues()` – returns all `Value` objects inside `Declaration`s.

## To-Do

* More convenience methods (like `selectorsWithElement($sId/Class/TagName)`,
  `attributesOfType($type)`, `removeAttributesOfType($type)`)
* Real multibyte support. Currently, only multibyte character sets whose first
  255 code points each take up one byte and match ASCII are supported (yes,
  UTF-8 fits this description).
* Named color support (using `Color` instead of an anonymous string literal)

## Use cases

### Use `Parser` to prepend an ID to all selectors

```php
$myId = "#my_id";
$parser = new \Sabberworm\CSS\Parser($css);
$cssDocument = $parser->parse();
foreach ($cssDocument->getAllDeclarationBlocks() as $block) {
    foreach ($block->getSelectors() as $selector) {
        // Loop over all selector parts (the comma-separated strings in a
        // selector) and prepend the ID.
        $selector->setSelector($myId.' '.$selector->getSelector());
    }
}
```

### Shrink all absolute sizes by half

```php
$parser = new \Sabberworm\CSS\Parser($css);
$cssDocument = $parser->parse();
foreach ($cssDocument->getAllValues() as $value) {
    if ($value instanceof CSSSize && !$value->isRelative()) {
        $value->setSize($value->getSize() / 2);
    }
}
```

### Remove unwanted rules

```php
$parser = new \Sabberworm\CSS\Parser($css);
$cssDocument = $parser->parse();
foreach($cssDocument->getAllRuleSets() as $oRuleSet) {
    // Note that the added dash will make this remove all rules starting with
    // `font-` (like `font-size`, `font-weight`, etc.) as well as a potential
    // `font` rule.
    $oRuleSet->removeRule('font-');
    $oRuleSet->removeRule('cursor');
}
```

### Output

To output the entire CSS document into a variable, call `->render()`:

```php
$parser = new \Sabberworm\CSS\Parser(file_get_contents('somefile.css'));
$cssDocument = $parser->parse();
print $cssDocument->render();
```

If you want to format the output, pass an instance of type
`\Sabberworm\CSS\OutputFormat`:

```php
$format = \Sabberworm\CSS\OutputFormat::create()
    ->indentWithSpaces(4)->setSpaceBetweenRules("\n");
print $cssDocument->render($format);
```

Or use one of the predefined formats:

```php
print $cssDocument->render(Sabberworm\CSS\OutputFormat::createPretty());
print $cssDocument->render(Sabberworm\CSS\OutputFormat::createCompact());
```

To see how output formatting works, look at the tests in
`tests/OutputFormatTest.php`.

## Examples

### Example 1 (At-Rules)

#### Input

```css
@charset "utf-8";

@font-face {
    font-family: "CrassRoots";
    src: url("../media/cr.ttf");
}

html, body {
    font-size: 1.6em;
}

@keyframes mymove {
    from {
        top: 0px;
    }
    to {
        top: 200px;
    }
}

```

<details>
  <summary><b>Structure (<code>var_dump()</code>)</b></summary>

```php
class Sabberworm\CSS\CSSList\Document#4 (2) {
  protected $contents =>
  array(4) {
    [0] =>
    class Sabberworm\CSS\Property\Charset#6 (2) {
      private $charset =>
      class Sabberworm\CSS\Value\CSSString#5 (2) {
        private $string =>
        string(5) "utf-8"
        protected $lineNumber =>
        int(1)
      }
      protected $lineNumber =>
      int(1)
    }
    [1] =>
    class Sabberworm\CSS\RuleSet\AtRuleSet#7 (4) {
      private $type =>
      string(9) "font-face"
      private $arguments =>
      string(0) ""
      private $rules =>
      array(2) {
        'font-family' =>
        array(1) {
          [0] =>
          class Sabberworm\CSS\Rule\Rule#8 (4) {
            private $rule =>
            string(11) "font-family"
            private $value =>
            class Sabberworm\CSS\Value\CSSString#9 (2) {
              private $string =>
              string(10) "CrassRoots"
              protected $lineNumber =>
              int(4)
            }
            private $isImportant =>
            bool(false)
            protected $lineNumber =>
            int(4)
          }
        }
        'src' =>
        array(1) {
          [0] =>
          class Sabberworm\CSS\Rule\Rule#10 (4) {
            private $rule =>
            string(3) "src"
            private $value =>
            class Sabberworm\CSS\Value\URL#11 (2) {
              private $url =>
              class Sabberworm\CSS\Value\CSSString#12 (2) {
                private $string =>
                string(15) "../media/cr.ttf"
                protected $lineNumber =>
                int(5)
              }
              protected $lineNumber =>
              int(5)
            }
            private $isImportant =>
            bool(false)
            protected $lineNumber =>
            int(5)
          }
        }
      }
      protected $lineNumber =>
      int(3)
    }
    [2] =>
    class Sabberworm\CSS\RuleSet\DeclarationBlock#13 (3) {
      private $selectors =>
      array(2) {
        [0] =>
        class Sabberworm\CSS\Property\Selector#14 (2) {
          private $selector =>
          string(4) "html"
          private $specificity =>
          NULL
        }
        [1] =>
        class Sabberworm\CSS\Property\Selector#15 (2) {
          private $selector =>
          string(4) "body"
          private $specificity =>
          NULL
        }
      }
      private $rules =>
      array(1) {
        'font-size' =>
        array(1) {
          [0] =>
          class Sabberworm\CSS\Rule\Rule#16 (4) {
            private $rule =>
            string(9) "font-size"
            private $value =>
            class Sabberworm\CSS\Value\Size#17 (4) {
              private $size =>
              double(1.6)
              private $unit =>
              string(2) "em"
              private $isColorComponent =>
              bool(false)
              protected $lineNumber =>
              int(9)
            }
            private $isImportant =>
            bool(false)
            protected $lineNumber =>
            int(9)
          }
        }
      }
      protected $lineNumber =>
      int(8)
    }
    [3] =>
    class Sabberworm\CSS\CSSList\KeyFrame#18 (4) {
      private $vendorKeyFrame =>
      string(9) "keyframes"
      private $animationName =>
      string(6) "mymove"
      protected $contents =>
      array(2) {
        [0] =>
        class Sabberworm\CSS\RuleSet\DeclarationBlock#19 (3) {
          private $selectors =>
          array(1) {
            [0] =>
            class Sabberworm\CSS\Property\Selector#20 (2) {
              private $selector =>
              string(4) "from"
              private $specificity =>
              NULL
            }
          }
          private $rules =>
          array(1) {
            'top' =>
            array(1) {
              [0] =>
              class Sabberworm\CSS\Rule\Rule#21 (4) {
                private $rule =>
                string(3) "top"
                private $value =>
                class Sabberworm\CSS\Value\Size#22 (4) {
                  private $size =>
                  double(0)
                  private $unit =>
                  string(2) "px"
                  private $isColorComponent =>
                  bool(false)
                  protected $lineNumber =>
                  int(13)
                }
                private $isImportant =>
                bool(false)
                protected $lineNumber =>
                int(13)
              }
            }
          }
          protected $lineNumber =>
          int(13)
        }
        [1] =>
        class Sabberworm\CSS\RuleSet\DeclarationBlock#23 (3) {
          private $selectors =>
          array(1) {
            [0] =>
            class Sabberworm\CSS\Property\Selector#24 (2) {
              private $selector =>
              string(2) "to"
              private $specificity =>
              NULL
            }
          }
          private $rules =>
          array(1) {
            'top' =>
            array(1) {
              [0] =>
              class Sabberworm\CSS\Rule\Rule#25 (4) {
                private $rule =>
                string(3) "top"
                private $value =>
                class Sabberworm\CSS\Value\Size#26 (4) {
                  private $size =>
                  double(200)
                  private $unit =>
                  string(2) "px"
                  private $isColorComponent =>
                  bool(false)
                  protected $lineNumber =>
                  int(14)
                }
                private $isImportant =>
                bool(false)
                protected $lineNumber =>
                int(14)
              }
            }
          }
          protected $lineNumber =>
          int(14)
        }
      }
      protected $lineNumber =>
      int(12)
    }
  }
  protected $lineNumber =>
  int(1)
}

```

</details>

#### Output (`render()`)

```css
@charset "utf-8";
@font-face {font-family: "CrassRoots";src: url("../media/cr.ttf");}
html, body {font-size: 1.6em;}
@keyframes mymove {from {top: 0px;} to {top: 200px;}}
```

### Example 2 (Values)

#### Input

```css
#header {
    margin: 10px 2em 1cm 2%;
    font-family: Verdana, Helvetica, "Gill Sans", sans-serif;
    color: red !important;
}

```

<details>
  <summary><b>Structure (<code>var_dump()</code>)</b></summary>

```php
class Sabberworm\CSS\CSSList\Document#4 (2) {
  protected $contents =>
  array(1) {
    [0] =>
    class Sabberworm\CSS\RuleSet\DeclarationBlock#5 (3) {
      private $selectors =>
      array(1) {
        [0] =>
        class Sabberworm\CSS\Property\Selector#6 (2) {
          private $selector =>
          string(7) "#header"
          private $specificity =>
          NULL
        }
      }
      private $rules =>
      array(3) {
        'margin' =>
        array(1) {
          [0] =>
          class Sabberworm\CSS\Rule\Rule#7 (4) {
            private $rule =>
            string(6) "margin"
            private $value =>
            class Sabberworm\CSS\Value\RuleValueList#12 (3) {
              protected $components =>
              array(4) {
                [0] =>
                class Sabberworm\CSS\Value\Size#8 (4) {
                  private $size =>
                  double(10)
                  private $unit =>
                  string(2) "px"
                  private $isColorComponent =>
                  bool(false)
                  protected $lineNumber =>
                  int(2)
                }
                [1] =>
                class Sabberworm\CSS\Value\Size#9 (4) {
                  private $size =>
                  double(2)
                  private $unit =>
                  string(2) "em"
                  private $isColorComponent =>
                  bool(false)
                  protected $lineNumber =>
                  int(2)
                }
                [2] =>
                class Sabberworm\CSS\Value\Size#10 (4) {
                  private $size =>
                  double(1)
                  private $unit =>
                  string(2) "cm"
                  private $isColorComponent =>
                  bool(false)
                  protected $lineNumber =>
                  int(2)
                }
                [3] =>
                class Sabberworm\CSS\Value\Size#11 (4) {
                  private $size =>
                  double(2)
                  private $unit =>
                  string(1) "%"
                  private $isColorComponent =>
                  bool(false)
                  protected $lineNumber =>
                  int(2)
                }
              }
              protected $separator =>
              string(1) " "
              protected $lineNumber =>
              int(2)
            }
            private $isImportant =>
            bool(false)
            protected $lineNumber =>
            int(2)
          }
        }
        'font-family' =>
        array(1) {
          [0] =>
          class Sabberworm\CSS\Rule\Rule#13 (4) {
            private $rule =>
            string(11) "font-family"
            private $value =>
            class Sabberworm\CSS\Value\RuleValueList#15 (3) {
              protected $components =>
              array(4) {
                [0] =>
                string(7) "Verdana"
                [1] =>
                string(9) "Helvetica"
                [2] =>
                class Sabberworm\CSS\Value\CSSString#14 (2) {
                  private $string =>
                  string(9) "Gill Sans"
                  protected $lineNumber =>
                  int(3)
                }
                [3] =>
                string(10) "sans-serif"
              }
              protected $sSeparator =>
              string(1) ","
              protected $lineNumber =>
              int(3)
            }
            private $isImportant =>
            bool(false)
            protected $lineNumber =>
            int(3)
          }
        }
        'color' =>
        array(1) {
          [0] =>
          class Sabberworm\CSS\Rule\Rule#16 (4) {
            private $rule =>
            string(5) "color"
            private $value =>
            string(3) "red"
            private $isImportant =>
            bool(true)
            protected $lineNumber =>
            int(4)
          }
        }
      }
      protected $lineNumber =>
      int(1)
    }
  }
  protected $lineNumber =>
  int(1)
}

```

</details>

#### Output (`render()`)

```css
#header {margin: 10px 2em 1cm 2%;font-family: Verdana,Helvetica,"Gill Sans",sans-serif;color: red !important;}
```

## Class diagram

```mermaid
classDiagram
    direction LR

    class Anchor {
    }
    class AtRule {
        <<interface>>
    }
    class AtRuleBlockList {
    }
    class AtRuleSet {
    }
    class CSSBlockList {
        <<abstract>>
    }
    class CSSElement {
        <<interface>>
    }
    class CSSFunction {
    }
    class CSSList {
        <<abstract>>
    }
    class CSSListItem {
        <<interface>>
    }
    class CSSNamespace {
    }
    class CSSString {
    }
    class CalcFunction {
    }
    class CalcRuleValueList {
    }
    class Charset {
    }
    class Color {
    }
    class Comment {
    }
    class Commentable {
        <<interface>>
    }
    class DeclarationBlock {
    }
    class Document {
    }
    class Import {
    }
    class KeyFrame {
    }
    class KeyframeSelector {
    }
    class LineName {
    }
    class OutputException {
    }
    class OutputFormat {
    }
    class OutputFormatter {
    }
    class Parser {
    }
    class ParserState {
    }
    class Positionable {
        <<interface>>
    }
    class PrimitiveValue {
        <<abstract>>
    }
    class Renderable {
        <<interface>>
    }
    class Declaration {
    }
    class DeclarationList {
        <<interface>>
    }
    class RuleSet {
    }
    class RuleValueList {
    }
    class Selector {
    }
    class Settings {
    }
    class Size {
    }
    class SourceException {
    }
    class SpecificityCalculator {
    }
    class URL {
    }
    class UnexpectedEOFException {
    }
    class UnexpectedTokenException {
    }
    class Value {
        <<abstract>>
    }
    class ValueList {
        <<abstract>>
    }

    Anchor ..> ParserState: dependency
    CSSListItem <|-- AtRule: inheritance
    AtRule <|.. AtRuleBlockList: realization
    CSSBlockList <|-- AtRuleBlockList: inheritance
    AtRule <|.. AtRuleSet: realization
    RuleSet <|-- AtRuleSet: inheritance
    CSSList <|-- CSSBlockList: inheritance
    Renderable <|-- CSSElement: inheritance
    ValueList <|-- CSSFunction: inheritance
    CSSElement <|.. CSSList: realization
    CSSListItem <|.. CSSList: realization
    CSSList ..> Charset: dependency
    CSSList ..> Import: dependency
    Positionable <|.. CSSList: realization
    Commentable <|-- CSSListItem: inheritance
    Renderable <|-- CSSListItem: inheritance
    AtRule <|.. CSSNamespace: realization
    Positionable <|.. CSSNamespace: realization
    PrimitiveValue <|-- CSSString: inheritance
    CSSFunction <|-- CalcFunction: inheritance
    RuleValueList <|-- CalcRuleValueList: inheritance
    AtRule <|.. Charset: realization
    Charset ..> CSSString: dependency
    Positionable <|.. Charset: realization
    CSSFunction <|-- Color: inheritance
    Positionable <|.. Comment: realization
    Renderable <|.. Comment: realization
    CSSElement <|.. DeclarationBlock: realization
    CSSListItem <|.. DeclarationBlock: realization
    Positionable <|.. DeclarationBlock: realization
    DeclarationList <|.. DeclarationBlock: realization
    DeclarationBlock ..> RuleSet: dependency
    DeclarationBlock ..> Selector: dependency
    CSSBlockList <|-- Document: inheritance
    AtRule <|.. Import: realization
    Positionable <|.. Import: realization
    AtRule <|.. KeyFrame: realization
    CSSList <|-- KeyFrame: inheritance
    Selector <|-- KeyframeSelector: inheritance
    ValueList <|-- LineName: inheritance
    SourceException <|-- OutputException: inheritance
    OutputFormat ..> OutputFormatter: dependency
    OutputFormatter ..> OutputFormat: dependency
    Parser ..> ParserState: dependency
    ParserState ..> Settings: dependency
    Value <|-- PrimitiveValue: inheritance
    CSSElement <|.. Declaration: realization
    Commentable <|.. Declaration: realization
    Positionable <|.. Declaration: realization
    Declaration ..> RuleValueList: dependency
    CSSElement <|.. RuleSet: realization
    CSSListItem <|.. RuleSet: realization
    Positionable <|.. RuleSet: realization
    RuleSet ..> Declaration: dependency
    DeclarationList <|.. RuleSet: realization
    ValueList <|-- RuleValueList: inheritance
    Renderable <|.. Selector: realization
    PrimitiveValue <|-- Size: inheritance
    Exception <|-- SourceException: inheritance
    Positionable <|.. SourceException: realization
    URL ..> CSSString: dependency
    PrimitiveValue <|-- URL: inheritance
    UnexpectedTokenException <|-- UnexpectedEOFException: inheritance
    SourceException <|-- UnexpectedTokenException: inheritance
    CSSElement <|.. Value: realization
    Positionable <|.. Value: realization
    Value <|-- ValueList: inheritance
    CSSList ..> CSSList: dependency
    CSSList ..> Comment: dependency
    CSSList ..> RuleSet: dependency
    CSSNamespace ..> Comment: dependency
    Charset ..> Comment: dependency
    Import ..> Comment: dependency
    OutputFormat ..> OutputFormat: dependency
    Declaration ..> Comment: dependency
    RuleSet ..> Comment: dependency
    ValueList ..> Value: dependency
```

## API and deprecation policy

Please have a look at our
[API and deprecation policy](docs/API-and-deprecation-policy.md).

## Contributing

Contributions in the form of bug reports, feature requests, or pull requests are
more than welcome. :pray: Please have a look at our
[contribution guidelines](CONTRIBUTING.md) to learn more about how to
contribute to PHP-CSS-Parser.

## Contributors and acknowledgments

* [oliverklee](https://github.com/oliverklee) for lots of refactorings, code
  modernizations, and CI integrations
* [raxbg](https://github.com/raxbg) for contributions to parsing `calc` and grid
  lines, and for various bug fixes.
* [westonruter](https://github.com/westonruter) for bug fixes and improvements.
* [FMCorz](https://github.com/FMCorz) for many patches and suggestions,
  including support for parsing comments and IE hacks in lenient mode.
* [Lullabot](https://github.com/Lullabot) for a patch that makes the line number
  available for each parsed token.
* [ju1ius](https://github.com/ju1ius) for the specificity parsing code and the
  ability to expand and compact shorthand properties.
* [ossinkine](https://github.com/ossinkine) for a 150-fold performance boost.
* [GaryJones](https://github.com/GaryJones) for valuable input
  and [https://css-specificity.info/](https://css-specificity.info/).
* [docteurklein](https://github.com/docteurklein) for output formatting and
  inspiration for `CSSList->remove()`.
* [nicolopignatelli](https://github.com/nicolopignatelli) for PSR-0
  compatibility.
* [diegoembarcadero](https://github.com/diegoembarcadero) for keyframe at-rule
  parsing.
* [goetas](https://github.com/goetas) for `@namespace` at-rule support.
* [ziegenberg](https://github.com/ziegenberg) for general housekeeping and
  cleanup.
* [View full list](https://github.com/sabberworm/PHP-CSS-Parser/contributors)

## Misc

### Legacy Support

See the `0.9.0` tag for the latest pre-PSR-0 version of this project.
