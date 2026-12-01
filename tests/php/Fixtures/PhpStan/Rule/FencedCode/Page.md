# Page

```php
use Brnshkr\Config\Tests\Fixtures\PhpStan\Rule\FencedCode\Builder;

Builder::create()->build();
Builder::missing(); // ERROR Method `Brnshkr\Config\Tests\Fixtures\PhpStan\Rule\FencedCode\Builder::missing()` does not exist.
```

```php
namespace Brnshkr\Config\Tests\Fixtures\PhpStan\Rule\FencedCode;

Builder::create()->build();
```

```php
namespace Acme\User;

UserRule::create();
```

```php
/**
 * ```php
 * Missing::create(); // ERROR Class `Missing` does not exist.
 * ```
 */
function acme(): void {}
```

```php file=../EmailTest.php // ERROR Unsupported code block file path "../EmailTest.php", use a relative path such as "tests/EmailTest.php".
use Brnshkr\Config\Tests\Fixtures\PhpStan\Rule\FencedCode\Builder;

Builder::create()->build();
```

```php file=/tests/EmailTest.php // ERROR Unsupported code block file path "/tests/EmailTest.php", use a relative path such as "tests/EmailTest.php".
use Brnshkr\Config\Tests\Fixtures\PhpStan\Rule\FencedCode\Builder;

Builder::create()->build();
```

```php file=tests/EmailTest.php
use Brnshkr\Config\Tests\Fixtures\PhpStan\Rule\FencedCode\Builder;

Builder::create()->build();
```
