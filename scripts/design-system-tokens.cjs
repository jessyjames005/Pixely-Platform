const fs = require('node:fs')
const path = require('node:path')
const Module = require('node:module')
const typescript = require('typescript')

const projectRoot = path.resolve(__dirname, '..')
const sourcePath = path.join(projectRoot, 'resources/js/design-system/tokens/design-tokens.ts')
const stylesheetPath = path.join(projectRoot, 'resources/js/shared/styles/design-system.scss')
const generatedBlockPattern = /\/\* BEGIN GENERATED PIXELY DESIGN TOKENS \*\/[\s\S]*?\/\* END GENERATED PIXELY DESIGN TOKENS \*\//

function loadDesignTokens() {
  // Evaluate the source module itself so the generator never maintains a second token configuration.
  const source = fs.readFileSync(sourcePath, 'utf8')
  const compiled = typescript.transpileModule(source, {
    compilerOptions: {
      module: typescript.ModuleKind.CommonJS,
      target: typescript.ScriptTarget.ES2022,
    },
  })
  const tokenModule = new Module(sourcePath, module)
  tokenModule.filename = sourcePath
  tokenModule.paths = Module._nodeModulePaths(path.dirname(sourcePath))
  tokenModule._compile(compiled.outputText, sourcePath)
  return tokenModule.exports
}

function generateCssBlock(tokens = loadDesignTokens()) {
  return tokens.renderStylesheetTokens()
}

function readStylesheet() {
  return fs.readFileSync(stylesheetPath, 'utf8')
}

function checkFreshness() {
  const stylesheet = readStylesheet()
  const match = stylesheet.match(generatedBlockPattern)
  const expected = generateCssBlock()

  return {
    fresh: match?.[0] === expected,
    expected,
    actual: match?.[0] ?? null,
  }
}

function writeGeneratedBlock() {
  const stylesheet = readStylesheet()
  if (!generatedBlockPattern.test(stylesheet)) {
    throw new Error(`Generated token block markers are missing from ${stylesheetPath}.`)
  }

  fs.writeFileSync(
    stylesheetPath,
    stylesheet.replace(generatedBlockPattern, generateCssBlock()),
    'utf8',
  )
}

if (require.main === module) {
  const [mode] = process.argv.slice(2)

  if (mode === '--write') {
    writeGeneratedBlock()
  } else if (mode === '--check') {
    const result = checkFreshness()
    if (!result.fresh) {
      console.error('Design System stylesheet tokens are stale. Run npm run generate:design-system-tokens.')
      process.exitCode = 1
    }
  } else {
    console.error('Usage: node scripts/design-system-tokens.cjs --check|--write')
    process.exitCode = 1
  }
}

module.exports = {
  checkFreshness,
  generateCssBlock,
  loadDesignTokens,
  writeGeneratedBlock,
}
