# 🔷 TypeScript [🔍](../../conf/tsconfig.base.json 'Go to source')

The shipped `tsconfig.base.json` is the @brnshkr compiler baseline: strict beyond `strict`, bundler-first,
type-checking only. Unlike the other modules it is a plain config file rather than a builder.

## Usage

```jsonc
// ./conf/tsconfig.app.json
{
  "extends": "@brnshkr/config/conf/tsconfig.base.json"
}
```

`make configs` writes it and links `./tsconfig.json` to it.
`${configDir}` and every path in it resolve from the root, where `tsc`, ESLint, and the editor load the project.
Without symlinks the root gets `{ "extends": "./conf/tsconfig.app.json" }`.

Emitting is left to the build tool, and JavaScript files are checked alongside TypeScript ones.

## Customizing

Override a field in your own `conf/tsconfig.app.json`. It wins over the base.

```jsonc
// ./conf/tsconfig.app.json
{
  "extends": "@brnshkr/config/conf/tsconfig.base.json",
  "compilerOptions": {
    "paths": {
      "$user/*": ["./src/user/*"],
      "$email/*": ["./src/email/*"]
    }
  }
}
```

The `paths` defined here are what [`brnshkr/require-import-alias`](./eslint/rules/require-import-alias.md)
reads to enforce alias imports.
