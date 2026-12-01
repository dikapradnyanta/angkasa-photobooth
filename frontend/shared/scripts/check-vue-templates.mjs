import { existsSync, readdirSync, readFileSync } from 'node:fs'
import { createRequire } from 'node:module'
import { dirname, join, relative, resolve } from 'node:path'

const GLOBALS = new Set([
  '$', 'Math', 'Date', 'JSON', 'console', 'window', 'document', 'Object', 'Array',
  'String', 'Number', 'Boolean', 'Promise', 'setTimeout', 'clearTimeout',
  'setInterval', 'clearInterval', 'URL', 'Blob', 'File', 'FileReader', 'Image',
  'navigator', 'location', 'history', 'localStorage', 'sessionStorage', 'Intl',
  'parseInt', 'parseFloat', 'isNaN', 'alert', 'confirm', 'prompt', 'fetch',
  'requestAnimationFrame', 'cancelAnimationFrame', 'structuredClone',
  'encodeURIComponent', 'decodeURIComponent', 'FormData', 'AbortController',
  'CustomEvent', 'Event', 'HTMLElement', 'ImageData', 'Audio', 'ResizeObserver',
  'IntersectionObserver', 'crypto', 'performance', 'globalThis',
  'Map', 'Set', 'WeakMap', 'WeakSet', 'Reflect', 'Proxy', 'Infinity', 'NaN',
  'undefined', 'BigInt', 'Int8Array', 'Uint8Array', 'Float32Array', 'Float64Array',
  'ArrayBuffer', 'TextEncoder', 'TextDecoder', 'queueMicrotask', 'Symbol', 'RegExp',
  'Error', 'TypeError', 'RangeError', 'AggregateError', 'WeakRef', 'FinalizationRegistry',
  'Request', 'Response', 'Headers', 'AbortSignal', 'ReadableStream', 'WritableStream',
  'DOMParser', 'Node'
])

const skipDirs = new Set(['node_modules', 'dist', '.git'])

function findVueRoot(startDir) {
  let dir = resolve(startDir)
  while (true) {
    if (existsSync(join(dir, 'node_modules', 'vue'))) return dir
    const parent = dirname(dir)
    if (parent === dir) return process.cwd()
    dir = parent
  }
}

function vueFiles(dir) {
  const found = []
  for (const entry of readdirSync(dir, { withFileTypes: true })) {
    if (entry.isDirectory()) {
      if (!skipDirs.has(entry.name)) found.push(...vueFiles(join(dir, entry.name)))
    } else if (entry.name.endsWith('.vue')) {
      found.push(join(dir, entry.name))
    }
  }
  return found.sort()
}

function escapeRegExp(value) {
  return value.replace(/[.*+?^${}()|[\]\\]/g, '\\$&')
}

function lineFor(name, expressions, templateText) {
  const token = new RegExp(`(^|[^\\w$.])${escapeRegExp(name)}(?![\\w$])`)
  for (const expression of expressions) {
    if (token.test(expression.text)) return expression.line
  }
  const lines = templateText.split(/\r?\n/)
  for (let index = 0; index < lines.length; index++) {
    if (token.test(lines[index])) return index + 1
  }
  return 1
}

if (process.argv.length < 3) {
  console.error('Usage: node check-vue-templates.mjs <folder-src-app>')
  process.exit(2)
}

const target = resolve(process.cwd(), process.argv[2])
if (!existsSync(target) || !readdirSync(target)) {
  console.error(`Folder tidak ditemukan: ${target}`)
  process.exit(2)
}

const require = createRequire(join(findVueRoot(target), 'package.json'))
const { parse, compileScript, compileTemplate } = require('vue/compiler-sfc')
const { baseParse, NodeTypes } = require('@vue/compiler-dom')

function collectExpressions(node, expressions) {
  if (!node) return
  if (node.type === NodeTypes.COMPOUND_EXPRESSION) {
    node.children.forEach(child => collectExpressions(child, expressions))
    return
  }
  if (node.type === NodeTypes.SIMPLE_EXPRESSION) {
    if (node.loc && typeof node.content === 'string') {
      expressions.push({ text: node.content, line: node.loc.start.line })
    }
    return
  }
  if (node.type === NodeTypes.INTERPOLATION) {
    collectExpressions(node.content, expressions)
    return
  }
  node.props?.forEach(prop => {
    if (prop.type === NodeTypes.DIRECTIVE) {
      collectExpressions(prop.exp, expressions)
      collectExpressions(prop.arg, expressions)
    } else if (prop.type === NodeTypes.ATTRIBUTE) {
      collectExpressions(prop.value, expressions)
    }
  })
  node.branches?.forEach(branch => collectExpressions(branch, expressions))
  node.children?.forEach(child => collectExpressions(child, expressions))
}

const errors = []
let checked = 0

for (const file of vueFiles(target)) {
  const label = relative(process.cwd(), file).replace(/\\/g, '/')
  const source = readFileSync(file, 'utf8')
  const { descriptor, errors: parseErrors } = parse(source, { filename: file })
  if (parseErrors.length) {
    parseErrors.forEach(error => errors.push(`${label}:${error.loc?.start?.line || 1} — ${error.message}`))
    continue
  }

  let bindings = {}
  if (descriptor.script || descriptor.scriptSetup) {
    try {
      bindings = compileScript(descriptor, { id: label }).bindings || {}
    } catch (error) {
      errors.push(`${label}:1 — ${error.message}`)
      continue
    }
  }

  const compiled = compileTemplate({
    id: label,
    filename: file,
    source: descriptor.template?.content || '',
    compilerOptions: { bindingMetadata: bindings }
  })
  compiled.errors.forEach(error => {
    errors.push(`${label}:${error.loc?.start?.line || 1} — ${error.message || String(error)}`)
  })

  const expressions = []
  collectExpressions(baseParse(descriptor.template?.content || ''), expressions)
  const unresolved = new Set(
    [...compiled.code.matchAll(/_ctx\.([A-Za-z_$][\w$]*)/g)]
      .map(match => match[1])
      .filter(name => !name.startsWith('$') && !GLOBALS.has(name))
  )
  for (const name of unresolved) {
    errors.push(`${label}:${lineFor(name, expressions, descriptor.template?.content || '')} — identifier "${name}" dipakai di template tapi tidak didefinisikan`)
  }
  checked++
}

if (errors.length) {
  errors.forEach(error => console.error(error))
  console.error(`lint:vue: ${errors.length} error pada ${checked} file .vue`)
  process.exit(1)
}

console.log(`lint:vue: bersih (${checked} file .vue)`)
