#!/usr/bin/env node
"use strict";
/**
 * Code Smell Explorer analyzer (Node.js port of analyzer/*.py).
 * Zero dependencies — runs with Node.js on Windows/macOS/Linux.
 * Usage: node code-smell-explorer/analyzer/build.js [output-folder]
 */
const fs = require("fs");
const path = require("path");
const { execFileSync } = require("child_process");

const HERE = __dirname;
const OUT = process.argv[2] ? path.resolve(process.argv[2]) : path.dirname(HERE);
const ROOT = process.env.SRC_ROOT
  ? path.resolve(process.env.SRC_ROOT)
  : path.resolve(HERE, "..", "..");

const WEIGHT = { 1: 16, 2: 8, 3: 4, 4: 2, 5: 1 };

// ============================================================================
// catalog.py
// ============================================================================
const PRIORITY_LEGEND = {
  1: ["Urgent", "Blocks safe change or carries high defect risk; fix first."],
  2: ["High", "Serious design debt; schedule in the next refactoring window."],
  3: ["Medium", "Noticeable debt; fix when touching the class."],
  4: ["Low", "Minor debt; opportunistic refactoring."],
  5: ["Minor", "Cosmetic or framework-conventional; track only."],
};

const SMELLS = [
  { id: "duplicated-code", name: "Duplicated Code", edition: "both", category: "Dispensables", detector: "direct",
    summary: "The same code structure appears in more than one place ('number one on the stink parade').",
    how: "Token-window clone detection (40 normalised tokens; variables/literals abstracted) across all analysed files. Measure: % of class lines that belong to a clone.",
    tiers: "dup % >= 50 and >= 250 duplicated lines: P1; >= 50%, or >= 35% with >= 100 lines: P2; >= 20%: P3; >= 10%: P4; >= 5% or >= 10 lines: P5. Clones shorter than 6 lines are ignored.",
    refactorings: ["Extract Method", "Pull Up Method", "Form Template Method", "Substitute Algorithm", "Extract Class"] },
  { id: "long-method", name: "Long Method", edition: "both", category: "Bloaters", detector: "direct",
    summary: "Methods that are long or branch-heavy are hard to understand; short well-named methods live best.",
    how: "Per method source lines (SLOC) and cyclomatic complexity (CC). Flagged when SLOC >= 25 or CC >= 10.",
    tiers: "SLOC >= 250 or CC >= 40: P1; >= 120 / 25: P2; >= 60 / 15: P3; >= 30 / 10: P4; >= 25: P5. One level more urgent when >= 8 methods are flagged.",
    refactorings: ["Extract Method", "Replace Temp with Query", "Decompose Conditional", "Replace Method with Method Object"] },
  { id: "large-class", name: "Large Class", edition: "both", category: "Bloaters", detector: "direct",
    summary: "A class trying to do too much: too many fields, methods or lines.",
    how: "Class SLOC, number of methods (NOM), fields (NOF) and WMC.",
    tiers: "SLOC >= 1500: P1; >= 800: P2; >= 500: P3; >= 300: P4. WMC >= 250 / 100 / 50 -> P1 / P2 / P3. NOM >= 40 / 25 / 15 -> P2 / P3 / P4. Worst tier wins.",
    refactorings: ["Extract Class", "Extract Subclass", "Extract Interface"] },
  { id: "long-parameter-list", name: "Long Parameter List", edition: "both", category: "Bloaters", detector: "direct",
    summary: "Long parameter lists are hard to understand and change often.",
    how: "Number of declared parameters per method.",
    tiers: ">= 7: P2; 5-6: P3; 4: P4 (class priority = worst method).",
    refactorings: ["Introduce Parameter Object", "Preserve Whole Object", "Replace Parameter with Method Call"] },
  { id: "primitive-obsession", name: "Primitive Obsession", edition: "both", category: "Bloaters", detector: "proxy",
    summary: "Domain concepts modelled with raw arrays, strings and type codes instead of small objects.",
    how: "Count of string-literal array-key reads ($row['psb'], $a['amount'] ...) = arrays used as records.",
    tiers: ">= 150: P2; >= 60: P3; >= 25: P4; >= 10: P5",
    refactorings: ["Replace Array with Object", "Replace Data Value with Object", "Replace Type Code with Class"] },
  { id: "data-clumps", name: "Data Clumps", edition: "both", category: "Bloaters", detector: "direct",
    summary: "The same few data items travel together through many signatures.",
    how: "Identical sets of >= 3 parameter names shared by several methods of the class.",
    tiers: "clump repeated in >= 10 methods: P3; >= 6: P4; >= 4: P5",
    refactorings: ["Extract Class", "Introduce Parameter Object", "Preserve Whole Object"] },
  { id: "switch-statements", name: "Switch Statements / Repeated Switches", edition: "both", category: "OO Abusers", detector: "direct",
    summary: "The same type-code conditional is scattered through the code; polymorphism should replace it.",
    how: "switch statements plus identical literal-comparison conditions (e.g. $productgroup=='rekapbilling') repeated in a class.",
    tiers: "repeats >= 30: P2; >= 15: P3; >= 6: P4; >= 3 or any switch: P5",
    refactorings: ["Replace Conditional with Polymorphism", "Replace Type Code with Subclasses / State-Strategy", "Introduce Null Object"] },
  { id: "temporary-field", name: "Temporary Field", edition: "both", category: "OO Abusers", detector: "proxy",
    summary: "Instance variables that are only used in one operation.",
    how: "Declared instance fields (no default) touched by exactly one non-constructor method.",
    tiers: ">= 3 fields: P4; otherwise P5",
    refactorings: ["Extract Class", "Introduce Null Object", "Replace field with local variable"] },
  { id: "refused-bequest", name: "Refused Bequest", edition: "both", category: "OO Abusers", detector: "proxy",
    summary: "A subclass uses little or nothing of what it inherits.",
    how: "Subclass of an analysed class that references none of the parent's members.",
    tiers: "P4",
    refactorings: ["Push Down Method / Field", "Replace Inheritance with Delegation"] },
  { id: "alternative-classes", name: "Alternative Classes with Different Interfaces", edition: "both", category: "OO Abusers", detector: "proxy",
    summary: "Classes doing the same job behind differently named methods.",
    how: "Unrelated class pairs sharing >= 30% duplicated lines while their method-name overlap (Jaccard) is < 0.4.",
    tiers: "P4",
    refactorings: ["Rename Method", "Move Method", "Extract Superclass"] },
  { id: "divergent-change", name: "Divergent Change", edition: "both", category: "Change Preventers", detector: "proxy",
    summary: "One class is changed for many different reasons.",
    how: "No change history available, so proxies are used: >= 3 field-cohesive method groups (LCOM4), or a very wide collaborator set (>= 20 project classes) in a class with >= 20 methods.",
    tiers: "wide-collaborator proxy: P2; LCOM4 >= 5: P2; LCOM4 3-4: P3",
    refactorings: ["Extract Class", "Split Phase"] },
  { id: "shotgun-surgery", name: "Shotgun Surgery", edition: "both", category: "Change Preventers", detector: "proxy",
    summary: "One logical change requires many small edits in many classes.",
    how: "Proxy: duplicated blocks copied across >= 4 different classes (a fix must be repeated in each) or classes depended on by >= 12 analysed classes.",
    tiers: "clone shared by >= 8 classes: P3; >= 4 classes: P4; fan-in >= 12: P4",
    refactorings: ["Move Method", "Move Field", "Inline Class"] },
  { id: "parallel-hierarchies", name: "Parallel Inheritance Hierarchies / Parallel Layers", edition: "1999", category: "Change Preventers", detector: "proxy",
    summary: "Adding a concept in one hierarchy forces a matching class in another.",
    how: "Families of classes sharing the same core concept name replicated in >= 3 layers.",
    tiers: "family >= 5 members: P3; otherwise P4",
    refactorings: ["Move Method", "Move Field", "Collapse Hierarchy"] },
  { id: "lazy-class", name: "Lazy Class / Lazy Element", edition: "both", category: "Dispensables", detector: "direct",
    summary: "A class that does not do enough to pay for itself.",
    how: "WMC <= 4, NOM <= 4, SLOC <= 30 and not a plain ActiveRecord data class.",
    tiers: "P5", refactorings: ["Inline Class", "Collapse Hierarchy"] },
  { id: "speculative-generality", name: "Speculative Generality (unused / dead code)", edition: "both", category: "Dispensables", detector: "direct",
    summary: "Hooks, parameters and members that nothing uses.",
    how: "Unused parameters, never-read local variables and private/protected methods never called anywhere in the analysed set.",
    tiers: "dead methods >= 3 or unused params >= 10: P4; flagged (>= 3 items): P5",
    refactorings: ["Remove Parameter", "Remove Dead Code", "Inline Method", "Collapse Hierarchy"] },
  { id: "data-class", name: "Data Class", edition: "both", category: "Dispensables", detector: "direct",
    summary: "Classes with data and accessors but no behaviour of their own.",
    how: ">= 80% of methods are accessors / framework boilerplate (tableName, rules, attributeLabels, relation getters).",
    tiers: "P5 (framework convention for ActiveRecord); P4 when public fields are exposed",
    refactorings: ["Encapsulate Field", "Move Method", "Remove Setting Method"] },
  { id: "comments", name: "Comments (commented-out code / deodorant)", edition: "both", category: "Dispensables", detector: "direct",
    summary: "Comments used as deodorant, and dead code left in comments.",
    how: "Lines in comments that look like code (statements, arrays, echo/print_r/exit debugging) and overall comment ratio.",
    tiers: ">= 200 lines: P2; >= 100: P3; >= 40: P4; >= 10: P5",
    refactorings: ["Extract Method", "Rename Method", "Remove Dead Code (use version control)"] },
  { id: "feature-envy", name: "Feature Envy", edition: "both", category: "Couplers", detector: "direct",
    summary: "A method more interested in another class's data than its own.",
    how: "Lanza-Marinescu style: ATFD (foreign property/getter accesses) >= 5, LAA (own / all accesses) < 0.33.",
    tiers: "ATFD >= 8: P3; otherwise P4. One level more urgent when >= 5 methods are flagged.",
    refactorings: ["Move Method", "Extract Method then Move Method"] },
  { id: "message-chains", name: "Message Chains", edition: "both", category: "Couplers", detector: "direct",
    summary: "a->b()->c()->d(): the client is coupled to the navigation structure.",
    how: "Chains with >= 3 non-fluent hops (query-builder and spreadsheet-styling fluent APIs are ignored).",
    tiers: ">= 10 chains: P3; >= 3: P4; otherwise P5",
    refactorings: ["Hide Delegate", "Extract Method + Move Method"] },
  { id: "middle-man", name: "Middle Man", edition: "both", category: "Couplers", detector: "direct",
    summary: "A class that mostly delegates to another class.",
    how: "Share of non-accessor methods that are one-line delegations to a field's method.",
    tiers: ">= 80%: P3; >= 50%: P4", refactorings: ["Remove Middle Man", "Inline Method"] },
  { id: "inappropriate-intimacy", name: "Inappropriate Intimacy / Insider Trading", edition: "both", category: "Couplers", detector: "proxy",
    summary: "Classes that know too much about each other.",
    how: "Mutual (bidirectional) references between analysed classes.",
    tiers: "P5 (ActiveRecord relation pairs are conventional)",
    refactorings: ["Move Method / Field", "Change Bidirectional Association to Unidirectional", "Hide Delegate"] },
  { id: "global-data", name: "Global Data (service locator access)", edition: "2018", category: "Data Dealers", detector: "direct",
    summary: "Data reachable and modifiable from anywhere.",
    how: "Uses of Yii::$app (global application singleton), `global` keyword, public static properties.",
    tiers: ">= 15 uses: P3; >= 6: P4; >= 3: P5",
    refactorings: ["Encapsulate Variable", "Inject dependency"] },
  { id: "mysterious-name", name: "Mysterious Name", edition: "2018", category: "Lexical", detector: "proxy",
    summary: "Cryptic or numbered names hide intent.",
    how: "Cryptic variable names (<= 2 chars, trailing digits like $psb1) and versioned method names (...V2, ...V3).",
    tiers: ">= 40: P4; >= 5: P5", refactorings: ["Rename Variable", "Change Function Declaration", "Rename Field"] },
  { id: "insider-not-assessed", name: "Not assessable statically", edition: "both", category: "n/a", detector: "none",
    summary: "Incomplete Library Class, Mutable Data, Loops and history-based Shotgun Surgery / Divergent Change could not be measured from a single snapshot.",
    how: "-", tiers: "-", refactorings: [] },
];

const SMELL_INDEX = Object.fromEntries(SMELLS.map((s) => [s.id, s]));

// ============================================================================
// lexer.py
// ============================================================================
const IDENT_RE = /\\?[A-Za-z_\u0080-\uffff][\w\u0080-\uffff]*(?:\\[A-Za-z_\u0080-\uffff][\w\u0080-\uffff]*)*/y;
const NUM_RE = /0[xX][0-9a-fA-F_]+|0[bB][01_]+|(?:\d[\d_]*\.?\d*|\.\d+)(?:[eE][+-]?\d+)?/y;
const SQ_RE = /'(?:[^'\\]|\\.)*'/sy;
const DQ_RE = /"(?:[^"\\]|\\.)*"/sy;
const BQ_RE = /`(?:[^`\\]|\\.)*`/sy;
const HEREDOC_RE = /<<<[ \t]*(['"]?)([A-Za-z_]\w*)\1\r?\n/y;
const INTERP_RE = /\$([A-Za-z_]\w*)/g;
const OPEN_TAG_RE = /<\?php|<\?=/gi;
const OPS3 = new Set(["<=>", "**=", "...", "<<=", ">>=", "??=", "?->", "===", "!=="]);
const OPS2 = new Set([
  "->", "=>", "::", "++", "--", "+=", "-=", "*=", "/=", ".=", "%=", "&=", "|=", "^=",
  "==", "!=", "<>", "<=", ">=", "&&", "||", "??", "<<", ">>", "**",
]);

function countNewlines(str, start, end) {
  let cnt = 0;
  for (let i = start; i < end; i++) if (str.charCodeAt(i) === 10) cnt++;
  return cnt;
}

function matchAt(re, text, pos) {
  re.lastIndex = pos;
  return re.exec(text);
}

function findInterp(body) {
  const out = [];
  INTERP_RE.lastIndex = 0;
  let m;
  while ((m = INTERP_RE.exec(body)) !== null) out.push(m[1]);
  return out;
}

function escapeRegExp(s) {
  return s.replace(/[.*+?^${}()|[\]\\]/g, "\\$&");
}

function scan(text) {
  const toks = [];
  const comments = [];
  const n = text.length;
  let i = 0;
  let line = 1;
  let inPhp = false;

  while (i < n) {
    if (!inPhp) {
      OPEN_TAG_RE.lastIndex = i;
      const m = OPEN_TAG_RE.exec(text);
      if (!m) break;
      line += countNewlines(text, i, m.index + m[0].length);
      i = m.index + m[0].length;
      inPhp = true;
      continue;
    }
    const c = text[i];
    if (c === "\n") {
      line++;
      i++;
      continue;
    }
    if (c === " " || c === "\t" || c === "\r" || c === "\f" || c === "\v") {
      i++;
      continue;
    }
    if (text.startsWith("?>", i)) {
      inPhp = false;
      toks.push({ t: "op", v: ";", line, x: null });
      i += 2;
      if (i < n && text[i] === "\n") {
        line++;
        i++;
      }
      continue;
    }
    if (text.startsWith("#[", i)) {
      let j = i + 2;
      let depth = 1;
      while (j < n && depth > 0) {
        const ch = text[j];
        if (ch === "\n") {
          line++;
          j++;
        } else if (ch === "'") {
          const m = matchAt(SQ_RE, text, j);
          if (m) {
            line += countNewlines(m[0], 0, m[0].length);
            j += m[0].length;
          } else j++;
        } else if (ch === '"') {
          const m = matchAt(DQ_RE, text, j);
          if (m) {
            line += countNewlines(m[0], 0, m[0].length);
            j += m[0].length;
          } else j++;
        } else if (ch === "[") {
          depth++;
          j++;
        } else if (ch === "]") {
          depth--;
          j++;
        } else {
          j++;
        }
      }
      i = j;
      continue;
    }
    if (c === "#" || text.startsWith("//", i)) {
      let j = i;
      while (j < n && text[j] !== "\n" && !text.startsWith("?>", j)) j++;
      comments.push([line, line, text.slice(i, j)]);
      i = j;
      continue;
    }
    if (text.startsWith("/*", i)) {
      const idx = text.indexOf("*/", i + 2);
      const j = idx < 0 ? n : idx + 2;
      const seg = text.slice(i, j);
      const nl = countNewlines(seg, 0, seg.length);
      comments.push([line, line + nl, seg]);
      line += nl;
      i = j;
      continue;
    }
    if (c === "$") {
      const m = matchAt(IDENT_RE, text, i + 1);
      if (m && !m[0].includes("\\")) {
        toks.push({ t: "var", v: m[0], line, x: null });
        i = i + 1 + m[0].length;
      } else {
        toks.push({ t: "op", v: "$", line, x: null });
        i++;
      }
      continue;
    }
    if (c === "'") {
      const m = matchAt(SQ_RE, text, i);
      if (m) {
        toks.push({ t: "str", v: m[0].slice(1, -1), line, x: [] });
        line += countNewlines(m[0], 0, m[0].length);
        i += m[0].length;
        continue;
      }
    }
    if (c === '"') {
      const m = matchAt(DQ_RE, text, i);
      if (m) {
        const body = m[0].slice(1, -1);
        toks.push({ t: "str", v: body, line, x: findInterp(body) });
        line += countNewlines(m[0], 0, m[0].length);
        i += m[0].length;
        continue;
      }
    }
    if (c === "`") {
      const m = matchAt(BQ_RE, text, i);
      if (m) {
        toks.push({ t: "str", v: m[0].slice(1, -1), line, x: findInterp(m[0]) });
        line += countNewlines(m[0], 0, m[0].length);
        i += m[0].length;
        continue;
      }
    }
    if (text.startsWith("<<<", i)) {
      const m = matchAt(HEREDOC_RE, text, i);
      if (m) {
        const label = m[2];
        const endRe = new RegExp(`^[ \\t]*${escapeRegExp(label)}\\b`, "gm");
        endRe.lastIndex = i + m[0].length;
        const endM = endRe.exec(text);
        const j = endM ? endM.index + endM[0].length : n;
        const body = endM ? text.slice(i + m[0].length, endM.index) : text.slice(i + m[0].length);
        toks.push({ t: "str", v: body, line, x: m[1] !== "'" ? findInterp(body) : [] });
        line += countNewlines(text, i, j);
        i = j;
        continue;
      }
    }
    const code = c.charCodeAt(0);
    if ((code >= 48 && code <= 57) || (c === "." && i + 1 < n && text.charCodeAt(i + 1) >= 48 && text.charCodeAt(i + 1) <= 57)) {
      const m = matchAt(NUM_RE, text, i);
      if (m && m[0].length > 0) {
        toks.push({ t: "num", v: m[0], line, x: null });
        i += m[0].length;
        continue;
      }
    }
    const m = matchAt(IDENT_RE, text, i);
    if (m) {
      toks.push({ t: "id", v: m[0], line, x: null });
      i += m[0].length;
      continue;
    }
    const op3 = text.slice(i, i + 3);
    if (OPS3.has(op3)) {
      toks.push({ t: "op", v: op3, line, x: null });
      i += 3;
      continue;
    }
    const op2 = text.slice(i, i + 2);
    if (OPS2.has(op2)) {
      toks.push({ t: "op", v: op2, line, x: null });
      i += 2;
      continue;
    }
    toks.push({ t: "op", v: c, line, x: null });
    i++;
  }
  return [toks, comments];
}

// ============================================================================
// structure.py
// ============================================================================
const MODIFIERS = new Set(["public", "protected", "private", "static", "abstract", "final", "var", "readonly"]);
const SCALARS = new Set([
  "int", "integer", "string", "bool", "boolean", "float", "double", "array", "callable",
  "iterable", "object", "mixed", "void", "self", "static", "null", "false", "true",
  "parent", "never",
]);
const GLOBAL_BUILTINS = new Set([
  "DateTime", "DateInterval", "DatePeriod", "DateTimeImmutable", "DateTimeZone",
  "Exception", "Throwable", "InvalidArgumentException", "RuntimeException",
  "LogicException", "ArrayObject", "ArrayIterator", "Closure", "stdClass",
  "Countable", "Iterator", "IteratorAggregate", "JsonSerializable", "PDO",
  "SplFileObject", "Traversable",
]);

function matchBracket(toks, i, open_, close) {
  let depth = 0;
  const n = toks.length;
  while (i < n) {
    const t = toks[i];
    if (t.t === "op") {
      if (t.v === open_) depth++;
      else if (t.v === close) {
        depth--;
        if (depth === 0) return i;
      }
    }
    i++;
  }
  return n - 1;
}

function resolve(name, namespace, uses, known = null) {
  if (!name) return name;
  if (name.startsWith("\\")) return name.slice(1);
  const lname = name.toLowerCase();
  if (lname === "self" || lname === "static" || lname === "parent") return name;
  const idx = name.indexOf("\\");
  const first = idx >= 0 ? name.slice(0, idx) : name;
  const rest = idx >= 0 ? name.slice(idx + 1) : "";
  if (Object.prototype.hasOwnProperty.call(uses, first)) {
    return uses[first] + (rest ? "\\" + rest : "");
  }
  if (idx >= 0) return (namespace ? namespace + "\\" : "") + name;
  const cand = (namespace ? namespace + "\\" : "") + name;
  if (known && known.has(cand)) return cand;
  if (GLOBAL_BUILTINS.has(name)) return name;
  return cand;
}

function qualifiedRun(toks, i) {
  const names = [];
  while (i < toks.length && !(toks[i].t === "op" && (toks[i].v === "{" || toks[i].v === ";"))) {
    if (toks[i].t === "id") {
      const lv = toks[i].v.toLowerCase();
      if (lv === "extends" || lv === "implements") break;
      names.push(toks[i].v);
    }
    i++;
  }
  return [names, i];
}

function parseParams(toks) {
  const params = [];
  let depth = 0;
  let cur = [];
  const pieces = [];
  for (const t of toks) {
    if (t.t === "op" && (t.v === "(" || t.v === "[" || t.v === "{")) depth++;
    else if (t.t === "op" && (t.v === ")" || t.v === "]" || t.v === "}")) depth--;
    if (t.t === "op" && t.v === "," && depth === 0) {
      pieces.push(cur);
      cur = [];
    } else {
      cur.push(t);
    }
  }
  if (cur.length) pieces.push(cur);
  for (const p of pieces) {
    let name = null;
    const types = [];
    let hasDef = false;
    for (let idx = 0; idx < p.length; idx++) {
      const t = p[idx];
      if (t.t === "var" && name === null) {
        name = t.v;
        hasDef = p.slice(idx + 1).some((x) => x.t === "op" && x.v === "=");
        break;
      }
      if (t.t === "id" && !MODIFIERS.has(t.v.toLowerCase())) types.push(t);
    }
    if (name) params.push([name, types, hasDef]);
  }
  return params;
}

function parseBody(ci, toks, i, end, namespace, uses) {
  while (i < end) {
    const startLine = toks[i].line;
    const mods = new Set();
    while (i < end && toks[i].t === "id" && MODIFIERS.has(toks[i].v.toLowerCase())) {
      mods.add(toks[i].v.toLowerCase());
      i++;
    }
    if (i >= end) break;
    const t = toks[i];
    if (t.t === "id" && t.v.toLowerCase() === "function") {
      const m = {
        name: "", vis: "public", static: false, abstract: false,
        line: mods.size ? startLine : t.line, end_line: 0,
        params: [], rettype: [], body: [], sig: [],
      };
      let j = i + 1;
      if (toks[j] && toks[j].t === "op" && toks[j].v === "&") j++;
      m.name = toks[j].v;
      j++;
      m.vis = mods.has("private") ? "private" : (mods.has("protected") ? "protected" : "public");
      m.static = mods.has("static");
      m.abstract = mods.has("abstract") || ci.kind === "interface";
      const pEnd = matchBracket(toks, j, "(", ")");
      m.params = parseParams(toks.slice(j + 1, pEnd));
      m.sig = toks.slice(i, pEnd + 1);
      let k = pEnd + 1;
      const ret = [];
      if (k < end && toks[k].t === "op" && toks[k].v === ":") {
        k++;
        while (k < end && !(toks[k].t === "op" && (toks[k].v === "{" || toks[k].v === ";"))) {
          ret.push(toks[k]);
          k++;
        }
      }
      m.rettype = ret;
      if (k < end && toks[k].t === "op" && toks[k].v === "{") {
        const bEnd = matchBracket(toks, k, "{", "}");
        m.body = toks.slice(k + 1, bEnd);
        m.end_line = toks[bEnd].line;
        i = bEnd + 1;
      } else {
        m.abstract = true;
        m.end_line = k < toks.length ? toks[k].line : m.line;
        i = k + 1;
      }
      ci.methods.push(m);
      continue;
    }
    if (t.t === "id" && t.v.toLowerCase() === "const") {
      while (i < end && !(toks[i].t === "op" && toks[i].v === ";")) {
        if (toks[i].t === "id" && i + 1 < end && toks[i + 1].t === "op" && toks[i + 1].v === "=") {
          ci.consts.push(toks[i].v);
        }
        i++;
      }
      i++;
      continue;
    }
    if (t.t === "id" && t.v.toLowerCase() === "use") {
      let j = i + 1;
      while (j < end && !(toks[j].t === "op" && (toks[j].v === ";" || toks[j].v === "{"))) {
        if (toks[j].t === "id") ci.traits.push(resolve(toks[j].v, namespace, uses));
        j++;
      }
      if (j < end && toks[j].v === "{") j = matchBracket(toks, j, "{", "}");
      i = j + 1;
      continue;
    }
    let j = i;
    const typeToks = [];
    while (j < end && toks[j].t !== "var" && !(toks[j].t === "op" && toks[j].v === ";")) {
      if (toks[j].t === "id") typeToks.push(toks[j]);
      j++;
    }
    if (j < end && toks[j].t === "var") {
      const vis = mods.has("private") ? "private" : (mods.has("protected") ? "protected" : "public");
      while (j < end && !(toks[j].t === "op" && toks[j].v === ";")) {
        if (toks[j].t === "var") {
          const hasDef = j + 1 < end && toks[j + 1].t === "op" && toks[j + 1].v === "=";
          ci.props.push([toks[j].v, vis, mods.has("static"), toks[j].line, hasDef, typeToks]);
          for (const x of typeToks) ci.type_refs.push(x.v);
        }
        if (toks[j].t === "op" && (toks[j].v === "[" || toks[j].v === "(")) {
          j = matchBracket(toks, j, toks[j].v, toks[j].v === "[" ? "]" : ")");
        }
        j++;
      }
      i = j + 1;
      continue;
    }
    i = j + 1;
  }
}

function parseFile(filePath, text) {
  const [toks, comments] = scan(text);
  const classes = [];
  let namespace = "";
  const uses = {};
  let i = 0;
  const n = toks.length;
  while (i < n) {
    const t = toks[i];
    if (t.t === "id") {
      const lv = t.v.toLowerCase();
      if (lv === "namespace" && i + 1 < n && toks[i + 1].t === "id") {
        namespace = toks[i + 1].v.replace(/^\\+/, "");
        i += 2;
        continue;
      }
      if (lv === "use") {
        let j = i + 1;
        const names = [];
        while (j < n && !(toks[j].t === "op" && toks[j].v === ";")) {
          names.push(toks[j]);
          j++;
        }
        const parts = [];
        let curparts = [];
        for (const tk of names) {
          if (tk.t === "op" && tk.v === ",") {
            parts.push(curparts);
            curparts = [];
          } else curparts.push(tk);
        }
        parts.push(curparts);
        for (const p of parts) {
          const ids = p.filter((x) => x.t === "id").map((x) => x.v);
          if (!ids.length || ids[0].toLowerCase() === "function" || ids[0].toLowerCase() === "const") continue;
          let fq, alias;
          if (ids.map((x) => x.toLowerCase()).includes("as") && ids.length >= 3) {
            fq = ids[0].replace(/^\\+/, "");
            alias = ids[ids.length - 1];
          } else {
            fq = ids[0].replace(/^\\+/, "");
            const segs = fq.split("\\");
            alias = segs[segs.length - 1];
          }
          uses[alias] = fq;
        }
        i = j + 1;
        continue;
      }
      const mods = new Set();
      let j = i;
      while (j < n && toks[j].t === "id" && ["abstract", "final", "readonly"].includes(toks[j].v.toLowerCase())) {
        mods.add(toks[j].v.toLowerCase());
        j++;
      }
      if (
        j < n && toks[j].t === "id" && ["class", "interface", "trait", "enum"].includes(toks[j].v.toLowerCase()) &&
        j + 1 < n && toks[j + 1].t === "id"
      ) {
        const ci = {
          kind: toks[j].v.toLowerCase(),
          name: toks[j + 1].v,
          namespace,
          fqcn: (namespace ? namespace + "\\" : "") + toks[j + 1].v,
          abstract: mods.has("abstract") || toks[j].v.toLowerCase() === "interface",
          final: mods.has("final"),
          extends: [], implements: [], traits: [],
          line: t.line, end_line: 0,
          methods: [], props: [], consts: [],
          uses: { ...uses }, file: filePath, type_refs: [],
        };
        let k = j + 2;
        while (k < n && !(toks[k].t === "op" && toks[k].v === "{")) {
          const kv = toks[k].t === "id" ? toks[k].v.toLowerCase() : "";
          if (kv === "extends" || kv === "implements") {
            const [names, k2] = qualifiedRun(toks, k + 1);
            const target = kv === "extends" ? ci.extends : ci.implements;
            for (const nm of names) target.push(resolve(nm, namespace, uses));
            if (kv === "extends" && ci.kind === "interface") {
              ci.implements.push(...ci.extends);
              ci.extends = [];
            }
            k = k2;
            continue;
          }
          k++;
        }
        if (k >= n) break;
        const end = matchBracket(toks, k, "{", "}");
        ci.end_line = toks[end].line;
        parseBody(ci, toks, k + 1, end, namespace, uses);
        classes.push(ci);
        i = end + 1;
        continue;
      }
    }
    i++;
  }
  return [classes, comments, toks];
}

// ============================================================================
// mbody.py
// ============================================================================
const CC_KEYWORDS = new Set(["if", "elseif", "for", "foreach", "while", "case", "catch", "and", "or", "xor"]);
const CC_OPS = new Set(["&&", "||", "?", "??"]);
const FLUENT = new Set([
  "find", "where", "andwhere", "orwhere", "orderby", "select", "addselect", "with", "joinwith",
  "innerjoin", "leftjoin", "asarray", "all", "one", "andfilterwhere", "groupby", "limit",
  "offset", "count", "sum", "createcommand", "bindvalue", "execute", "queryall", "queryone",
  "via", "viatable", "inverseof", "from", "indexby", "distinct", "having", "average", "max",
  "min", "exists", "column", "scalar", "orfilterwhere", "andhaving", "on", "alias",
  "getproperties", "setactivesheetindex", "getactivesheet", "getstyle", "applyfromarray",
  "getcolumndimension", "setautosize", "getrowdimension", "setrowheight", "setwidth",
  "setcreator", "setlastmodifiedby", "settitle", "setsubject",
  "setdescription", "setkeywords", "setcategory", "getfont", "setbold", "mergecells",
  "getalignment", "sethorizontal", "setvertical", "setsize", "setcolor", "getfill",
  "setfilltype", "getstartcolor", "setrgb", "getborders", "getallborders", "setborderstyle",
  "getborderbottom", "getbordertop", "setname", "getdefaultstyle", "getparent", "getcolor",
  "query", "wherehas", "wheredoesnthave", "wherein", "wherenotin", "wherenotnull", "wherenull",
  "wherebetween", "latest", "oldest", "first", "firstorfail", "findorfail", "get", "paginate",
  "pluck", "create", "update", "delete", "save", "load", "loadmissing", "belongsto", "hasmany",
  "hasone", "belongstomany", "morphto", "morphmany", "lockforupdate", "sharedlock", "sole",
  "value", "chunk", "each", "map", "filter", "reject", "reduce", "flatmap", "sortby",
  "sortbydesc", "values", "keys", "tobase", "toarray", "collect", "merge", "only", "except",
  "witherrors", "withinput", "route", "redirect", "back", "view", "json", "download",
]);
const ASSIGN_OPS = new Set(["=", ".=", "+=", "-=", "*=", "/=", "??=", "%=", "|=", "&=", "^="]);
const CRYPTIC_OK = new Set(["i", "j", "k", "n", "x", "y", "e", "id", "a", "b"]);
const CODEY_RE = /(;\s*$|^\s*[\$\}\{\)\]]|->|=>|::|\$\w+\s*[\.\+\-]?=|\bfunction\b|\becho\b|\bprint_r\b|\bvar_dump\b|\bexit\b|\breturn\b|\bforeach\b|\bif\s*\(|\w+\([^)]*\)\s*;?\s*$)/;

function normCond(tokens) {
  return tokens.map((t) => (t.t === "var" ? "$" + t.v : (t.t === "str" ? "'" + t.v + "'" : t.v))).join(" ");
}

function getHops(b, i) {
  const n = b.length;
  const hops = [];
  while (i < n && b[i].t === "op" && (b[i].v === "->" || b[i].v === "?->")) {
    if (i + 1 >= n || (b[i + 1].t !== "id" && b[i + 1].t !== "var")) break;
    const name = b[i + 1].v;
    let j = i + 2;
    let isCall = false;
    if (j < n && b[j].t === "op" && b[j].v === "(") {
      j = matchBracket(b, j, "(", ")") + 1;
      isCall = true;
    }
    while (j < n && b[j].t === "op" && b[j].v === "[") {
      j = matchBracket(b, j, "[", "]") + 1;
    }
    hops.push([name, isCall, i]);
    i = j;
  }
  return hops;
}

function recordChain(chains, line, root, hops) {
  const nonfluent = hops.filter((h) => !FLUENT.has(h[0].toLowerCase()));
  if (hops.length >= 3 && nonfluent.length >= 3) {
    chains.push({ line, root, hops: hops.map((h) => h[0]) });
  }
}

function analyzeMethod(ci, m, known) {
  const ns = ci.namespace;
  const uses = ci.uses;
  const b = m.body;
  const n = b.length;
  const codeLines = new Set();
  for (const t of m.sig) codeLines.add(t.line);
  for (const t of b) codeLines.add(t.line);
  if (!m.abstract) codeLines.add(m.end_line);

  let cc = 1, depth = 0, maxdepth = 0, switches = 0, ownAcc = 0, atfd = 0, arrKeys = 0, yiiApp = 0, stmts = 0, globalsUsed = 0;
  const props = new Set();
  const ownCalls = new Set();
  const foreignProv = new Set();
  const called = new Set();
  const refs = {};
  const chains = [];
  const conds = [];
  const varOcc = {};
  const varPos = {};
  const staticCalls = [];

  const inc = (obj, k, delta = 1) => { obj[k] = (obj[k] || 0) + delta; };
  const addref = (name) => {
    const low = name.toLowerCase();
    if (SCALARS.has(low) || low === "self" || low === "static" || low === "parent") return;
    inc(refs, resolve(name, ns, uses, known));
  };

  for (const [, types] of m.params) for (const tk of types) addref(tk.v);
  for (const tk of m.rettype) if (tk.t === "id") addref(tk.v);

  for (let i = 0; i < n; i++) {
    const t = b[i];
    const nxt = i + 1 < n ? b[i + 1] : null;
    const prv = i > 0 ? b[i - 1] : null;
    if (t.t === "op") {
      if (t.v === "{") { depth++; if (depth > maxdepth) maxdepth = depth; }
      else if (t.v === "}") depth--;
      else if (CC_OPS.has(t.v)) cc++;
      else if (t.v === ";") stmts++;
    } else if (t.t === "id") {
      const lv = t.v.toLowerCase();
      if (CC_KEYWORDS.has(lv) && !(prv && prv.t === "op" && (prv.v === "->" || prv.v === "::" || prv.v === "?->"))) {
        cc++;
        if ((lv === "if" || lv === "elseif" || lv === "while") && nxt && nxt.t === "op" && nxt.v === "(") {
          const e = matchBracket(b, i + 1, "(", ")");
          conds.push(normCond(b.slice(i + 2, e)));
        }
      } else if (lv === "switch") {
        switches++;
      } else if (lv === "global") {
        globalsUsed++;
      } else if (lv === "new" && nxt && nxt.t === "id") {
        if (!["static", "self", "parent", "class"].includes(nxt.v.toLowerCase())) addref(nxt.v);
      } else if (lv === "instanceof" && nxt && nxt.t === "id") {
        addref(nxt.v);
      } else if (lv === "catch" && nxt && nxt.v === "(") {
        const e = matchBracket(b, i + 1, "(", ")");
        for (const tk of b.slice(i + 2, e)) if (tk.t === "id") addref(tk.v);
      } else if (lv === "compact" && nxt && nxt.v === "(") {
        const e = matchBracket(b, i + 1, "(", ")");
        for (const tk of b.slice(i + 2, e)) if (tk.t === "str") inc(varOcc, tk.v);
      } else if (nxt && nxt.t === "op" && nxt.v === "::" && !(prv && prv.t === "op" && (prv.v === "->" || prv.v === "?->"))) {
        if (lv !== "self" && lv !== "static" && lv !== "parent") {
          addref(t.v);
          if (t.v.replace(/^\\+/, "") === "Yii" && i + 2 < n && b[i + 2].t === "var" && b[i + 2].v === "app") yiiApp++;
          if (i + 2 < n && b[i + 2].t === "id" && i + 3 < n && b[i + 3].v === "(") {
            called.add(b[i + 2].v);
            staticCalls.push([resolve(t.v, ns, uses, known), b[i + 2].v]);
            const e = matchBracket(b, i + 3, "(", ")");
            if (e + 1 < n && b[e + 1].t === "op" && (b[e + 1].v === "->" || b[e + 1].v === "?->")) {
              const hops = getHops(b, e + 1);
              recordChain(chains, t.line, t.v + "::" + b[i + 2].v + "()", hops);
              for (const [hname, isCall] of hops) {
                if (isCall) {
                  called.add(hname);
                  if (/^(get|has|is)[A-Z_]/.test(hname)) { atfd++; foreignProv.add("static:" + t.v); }
                } else {
                  atfd++;
                  foreignProv.add("static:" + t.v);
                }
              }
            }
          }
        } else {
          if (i + 2 < n && b[i + 2].t === "id" && i + 3 < n && b[i + 3].v === "(") {
            called.add(b[i + 2].v);
            ownCalls.add(b[i + 2].v);
          }
        }
      }
    } else if (t.t === "var") {
      const name = t.v;
      inc(varOcc, name);
      if (varPos[name] === undefined) varPos[name] = i;
      if (nxt && nxt.t === "op" && nxt.v === "[" && i + 2 < n && b[i + 2].t === "str" && i + 3 < n && b[i + 3].v === "]") {
        arrKeys++;
      }
      if (nxt && nxt.t === "op" && (nxt.v === "->" || nxt.v === "?->")) {
        const hops = getHops(b, i + 1);
        if (name === "this") {
          let rest = [];
          let recv = "this";
          if (hops.length) {
            const [h0, call0] = hops[0];
            if (call0) ownCalls.add(h0);
            else props.add(h0);
            ownAcc++;
            rest = hops.slice(1);
            recv = "this." + h0;
          }
          for (const [hname, isCall] of rest) {
            if (isCall) {
              called.add(hname);
              if (/^(get|has|is)[A-Z_]/.test(hname)) { atfd++; foreignProv.add(recv); }
            } else {
              atfd++;
              foreignProv.add(recv);
            }
          }
          if (rest.length) recordChain(chains, t.line, "$this->" + hops[0][0], rest);
        } else {
          for (const [hname, isCall] of hops) {
            if (isCall) {
              called.add(hname);
              if (/^(get|has|is)[A-Z_]/.test(hname)) { atfd++; foreignProv.add(name); }
            } else {
              atfd++;
              foreignProv.add(name);
            }
          }
          recordChain(chains, t.line, "$" + name, hops);
        }
      }
    } else if (t.t === "str" && t.x) {
      for (const vn of t.x) inc(varOcc, vn);
    }
  }

  const unusedParams = m.params.filter((p) => !varOcc[p[0]]).map((p) => p[0]);
  const unusedLocals = [];
  const pnames = new Set(m.params.map((p) => p[0]));
  for (const [name, cnt] of Object.entries(varOcc)) {
    if (cnt !== 1 || name === "this" || pnames.has(name)) continue;
    const pos = varPos[name];
    if (pos === undefined) continue;
    const nx = pos + 1 < n ? b[pos + 1] : null;
    const pv = pos > 0 ? b[pos - 1] : null;
    if (
      nx && nx.t === "op" && ASSIGN_OPS.has(nx.v) &&
      !(pv && (["as", "=>", "&", "(", ",", "[", "use"].includes(pv.v) || pv.t === "id"))
    ) {
      unusedLocals.push(name);
    }
  }

  let simpleAccessor = false;
  let delegate = false;
  if (!m.abstract && stmts <= 1 && n <= 12) {
    const tv = b.map((x) => x.v);
    if ((tv[0] === "return" && tv[1] === "this") || (b.length && b[0].t === "var" && b[0].v === "this")) {
      simpleAccessor = true;
    }
    if (
      b.length >= 6 && b[0].t === "id" && b[0].v.toLowerCase() === "return" &&
      b[1].t === "var" && b[1].v === "this" && b[2].v === "->" && b[4].v === "->" && b[5].t === "id"
    ) {
      delegate = true;
    }
  }

  const laa = ownAcc + atfd ? ownAcc / (ownAcc + atfd) : 1.0;
  const cryptic = [];
  for (const name of Object.keys(varOcc)) {
    if (name === "this") continue;
    if ((name.length <= 2 && !CRYPTIC_OK.has(name.toLowerCase())) || /[a-z]\d$/.test(name)) {
      cryptic.push(name);
    }
  }

  return {
    name: m.name, vis: m.vis, static: m.static, abstract: m.abstract,
    line: m.line, end_line: m.end_line, nparams: m.params.length,
    param_names: m.params.map((p) => p[0]),
    sloc: codeLines.size, loc: m.end_line - m.line + 1,
    code_lines: Array.from(codeLines).sort((a, b) => a - b),
    cc, maxdepth, switches, stmts,
    props: Array.from(props).sort(), own_calls: Array.from(ownCalls).sort(), own_acc: ownAcc,
    atfd, fdp: foreignProv.size, laa: Math.round(laa * 100) / 100,
    called: Array.from(called).sort(), refs, arr_keys: arrKeys,
    yii_app: yiiApp, chains, conds,
    unused_params: unusedParams, unused_locals: unusedLocals.sort(),
    accessor: simpleAccessor, delegate, globals: globalsUsed,
    cryptic: cryptic.sort(), static_calls: staticCalls,
  };
}

function commentStats(comments, first, last) {
  let clines = 0;
  let code = 0;
  const codeRanges = [];
  for (const [s, e, text] of comments) {
    if (e < first || s > last) continue;
    const lines = text.split("\n");
    for (let k = 0; k < lines.length; k++) {
      const ln = s + k;
      if (ln < first || ln > last) continue;
      clines++;
      let body = lines[k].trim();
      body = body.replace(/^(\/\/+|#+|\/\*+|\*+\/?|\*)\s*/, "");
      body = body.replace(/\*\/\s*$/, "").trim();
      if (!body || body.startsWith("@") || body.length < 3) continue;
      if (CODEY_RE.test(body) && !/^[A-Za-z][A-Za-z ,.'\-:]+$/.test(body)) {
        code++;
        codeRanges.push(ln);
      }
    }
  }
  return [clines, code, codeRanges];
}

// ============================================================================
// corpus.py
// ============================================================================
const EXT_DEPTH = {
  "Illuminate\\Database\\Eloquent\\Model": 1,
  "Illuminate\\Foundation\\Auth\\User": 2,
  "Illuminate\\Foundation\\Http\\FormRequest": 3,
  "Illuminate\\Http\\Request": 2,
  "Illuminate\\Routing\\Controller": 1,
  "Illuminate\\Console\\Command": 2,
  "Illuminate\\Support\\ServiceProvider": 1,
  "Illuminate\\View\\Component": 1,
  "Illuminate\\Notifications\\Notification": 1,
};

function discoverFiles() {
  let appDir = path.join(ROOT, "app");
  if (!fs.existsSync(appDir) || !fs.statSync(appDir).isDirectory()) {
    appDir = path.join(ROOT, "HasilLaut", "app");
  }
  const files = [];
  function walk(dir) {
    if (!fs.existsSync(dir)) return;
    for (const entry of fs.readdirSync(dir, { withFileTypes: true })) {
      const full = path.join(dir, entry.name);
      if (entry.isDirectory()) walk(full);
      else if (entry.name.endsWith(".php")) files.push(full);
    }
  }
  walk(appDir);
  files.sort();
  return files;
}

function loadCorpus() {
  const files = discoverFiles();
  return files.map((p) => {
    const rel = path.relative(ROOT, p).split(path.sep).join("/");
    const text = fs.readFileSync(p, "utf8");
    const [classes, comments, toks] = parseFile(rel, text);
    return [rel, text, classes, comments, toks];
  });
}

function computeLcom(d, methods) {
  const inst = methods.filter(
    (m) => !m.static && !m.abstract && !m.accessor && m.name.toLowerCase() !== "__construct"
  );
  const n = inst.length;
  let p = 0, q = 0;
  for (let a = 0; a < n; a++) {
    const sa = new Set(inst[a].props);
    for (let b = a + 1; b < n; b++) {
      if (inst[b].props.some((pr) => sa.has(pr))) q++;
      else p++;
    }
  }
  d.lcom1 = Math.max(0, p - q);
  const parent = Array.from({ length: n }, (_, idx) => idx);
  const find = (x) => {
    while (parent[x] !== x) { parent[x] = parent[parent[x]]; x = parent[x]; }
    return x;
  };
  const union = (a, b) => { const ra = find(a), rb = find(b); if (ra !== rb) parent[ra] = rb; };
  const byName = {};
  inst.forEach((m, idx) => { byName[m.name.toLowerCase()] = idx; });
  for (let a = 0; a < n; a++) {
    const sa = new Set(inst[a].props);
    for (let b = a + 1; b < n; b++) {
      if (inst[b].props.some((pr) => sa.has(pr))) union(a, b);
    }
    for (const c of inst[a].own_calls) {
      const j = byName[c.toLowerCase()];
      if (j !== undefined) union(a, j);
    }
  }
  const comps = new Map();
  for (let i = 0; i < n; i++) {
    const r = find(i);
    if (!comps.has(r)) comps.set(r, []);
    comps.get(r).push(i);
  }
  const compList = Array.from(comps.values());
  d.lcom4 = n ? compList.length : 0;
  d.lcom4_stateful = n ? compList.filter((c) => c.some((idx) => inst[idx].props.length > 0)).length : 0;
  d.lcom_groups = compList
    .sort((a, b) => b.length - a.length)
    .slice(0, 6)
    .map((c) => c.slice(0, 8).map((idx) => inst[idx].name));
}

function classMetrics(ci, rel, comments, tokLines, known) {
  const d = {
    fqcn: ci.fqcn, name: ci.name, namespace: ci.namespace, kind: ci.kind,
    abstract: ci.abstract, file: rel, line: ci.line, end_line: ci.end_line,
    extends: ci.extends, implements: ci.implements, traits: ci.traits,
  };
  d.loc = ci.end_line - ci.line + 1;
  d.sloc = tokLines.filter((x) => x >= ci.line && x <= ci.end_line).length;
  const [clines, codeC, codeRanges] = commentStats(comments, ci.line, ci.end_line);
  d.comment_lines = clines;
  d.commented_code_lines = codeC;
  d.commented_code_ranges = codeRanges;
  d.comment_ratio = clines + d.sloc ? Math.round((clines / (clines + d.sloc)) * 1000) / 1000 : 0;

  const methods = [];
  const refs = {};
  for (const m of ci.methods) {
    const md = analyzeMethod(ci, m, known);
    methods.push(md);
    for (const [k, v] of Object.entries(md.refs)) refs[k] = (refs[k] || 0) + v;
  }
  for (const r of [...ci.extends, ...ci.implements, ...ci.traits]) refs[r] = (refs[r] || 0) + 1;
  for (const name of ci.type_refs) {
    if (!SCALARS.has(name.toLowerCase())) {
      const res = resolve(name, ci.namespace, ci.uses, known);
      refs[res] = (refs[res] || 0) + 1;
    }
  }
  delete refs[ci.fqcn];
  d.out_refs = Object.keys(refs).sort();
  d.methods = methods;
  d.nom = methods.length;
  d.npm = methods.filter((m) => m.vis === "public").length;
  d.nof = ci.props.length;
  d.nof_static = ci.props.filter((p) => p[2]).length;
  d.public_fields = ci.props.filter((p) => p[1] === "public").map((p) => p[0]);
  d.nconst = ci.consts.length;
  d.wmc = methods.reduce((s, m) => s + m.cc, 0);
  d.max_cc = methods.length ? Math.max(...methods.map((m) => m.cc)) : 0;
  d.max_method_sloc = methods.length ? Math.max(...methods.map((m) => m.sloc)) : 0;
  d.avg_cc = methods.length ? Math.round((d.wmc / methods.length) * 100) / 100 : 0;
  const names = new Set(methods.map((m) => m.name.toLowerCase()));
  const called = new Set();
  for (const m of methods) for (const c of m.called) called.add(c.toLowerCase());
  let extCalled = 0;
  for (const c of called) if (!names.has(c)) extCalled++;
  d.rfc = methods.length + extCalled;
  computeLcom(d, methods);

  const temp = [];
  for (const p of ci.props) {
    if (p[2]) continue;
    const users = methods.filter((m) => m.props.includes(p[0])).map((m) => m.name);
    if (users.length === 1 && !["__construct", "init"].includes(users[0].toLowerCase()) && !p[4]) {
      temp.push(p[0]);
    }
  }
  d.temp_fields = temp;
  d.fields = ci.props.map((p) => p[0]);
  d.arr_keys = methods.reduce((s, m) => s + m.arr_keys, 0);
  d.yii_app = methods.reduce((s, m) => s + m.yii_app, 0);
  d.switches = methods.reduce((s, m) => s + m.switches, 0);
  d.globals = methods.reduce((s, m) => s + m.globals, 0);
  const cond = {};
  for (const m of methods) {
    for (const c of m.conds) {
      if (c.includes("'") && (c.includes("==") || c.includes("!=") || c.includes("==="))) {
        cond[c] = (cond[c] || 0) + 1;
      }
    }
  }
  d.cond_repeats = Object.fromEntries(Object.entries(cond).filter(([, n]) => n >= 2));
  d.static_props = ci.props.filter((p) => p[2] && p[1] !== "private").map((p) => p[0]);
  return d;
}

function buildClasses(parsed) {
  const known = new Set();
  for (const [, , classes] of parsed) for (const c of classes) known.add(c.fqcn);
  const out = {};
  for (const [rel, , classes, comments, toks] of parsed) {
    const tokLines = Array.from(new Set(toks.map((t) => t.line))).sort((a, b) => a - b);
    for (const ci of classes) out[ci.fqcn] = classMetrics(ci, rel, comments, tokLines, known);
  }
  const dit = (fq, appOnly, seen = new Set()) => {
    if (seen.has(fq)) return 0;
    seen.add(fq);
    const d = out[fq];
    if (!d.extends.length) return 0;
    let best = 0;
    for (const p of d.extends) {
      let v;
      if (out[p]) v = 1 + dit(p, appOnly, new Set(seen));
      else if (appOnly) v = p.toLowerCase().startsWith("app\\") ? 1 : 0;
      else v = 1 + (EXT_DEPTH[p] || 0);
      if (v > best) best = v;
    }
    return best;
  };
  for (const [fq, d] of Object.entries(out)) {
    d.parents = [...d.extends];
    d.dit = dit(fq, false);
    d.dit_app = dit(fq, true);
    d.noc = 0;
  }
  for (const d of Object.values(out)) {
    for (const p of d.extends) if (out[p]) out[p].noc++;
  }
  const ca = {};
  for (const [fq, d] of Object.entries(out)) {
    for (const r of d.out_refs) {
      if (out[r] && r !== fq) {
        if (!ca[r]) ca[r] = new Set();
        ca[r].add(fq);
      }
    }
  }
  for (const [fq, d] of Object.entries(out)) {
    d.used_by = ca[fq] ? Array.from(ca[fq]).sort() : [];
    d.ca = d.used_by.length;
    d.ce = d.out_refs.length;
    d.ce_app = d.out_refs.filter((r) => r.toLowerCase().startsWith("app\\")).length;
    d.cbo = new Set([...d.out_refs, ...d.used_by]).size;
  }
  return [out, known];
}

// ============================================================================
// clones.py
// ============================================================================
const W = 40;
const MIN_IDS = 6;
const MIN_REGION_LINES = 6;

function normaliseToks(toks) {
  return toks.map((t) => {
    if (t.t === "var") return "$";
    if (t.t === "str") return "S";
    if (t.t === "num") return "N";
    if (t.t === "id") return t.v.toLowerCase();
    return t.v;
  });
}

function detectClones(parsed) {
  const files = {};
  for (const [rel, , , , toks] of parsed) files[rel] = [toks, normaliseToks(toks)];
  const index = new Map();
  for (const [rel, [, norm]] of Object.entries(files)) {
    for (let i = 0; i <= norm.length - W; i++) {
      let idCount = 0;
      for (let k = i; k < i + W; k++) {
        const x = norm[k];
        if (x === "$" || (x.length > 0 && /[a-zA-Z]/.test(x[0]))) idCount++;
      }
      if (idCount < MIN_IDS) continue;
      const key = norm.slice(i, i + W).join("\x00");
      if (!index.has(key)) index.set(key, []);
      index.get(key).push([rel, i]);
    }
  }
  const dupTokens = {};
  for (const [rel, [, norm]] of Object.entries(files)) dupTokens[rel] = new Uint8Array(norm.length);
  const linesAb = new Map();
  const regionSeed = {};

  for (const occ of index.values()) {
    if (occ.length < 2) continue;
    occ.sort((a, b) => (a[0] < b[0] ? -1 : a[0] > b[0] ? 1 : a[1] - b[1]));
    const kept = [];
    const last = {};
    for (const [rel, i] of occ) {
      if (last[rel] !== undefined && i < last[rel] + W) continue;
      last[rel] = i;
      kept.push([rel, i]);
    }
    if (kept.length < 2) continue;
    const nfiles = new Set(kept.map((x) => x[0])).size;
    for (const [rel, i] of kept) {
      const toks = files[rel][0];
      const wl = new Set();
      for (let k = i; k < i + W; k++) {
        dupTokens[rel][k] = 1;
        wl.add(toks[k].line);
      }
      const partners = [];
      for (const [rel2, j] of kept) {
        if (rel2 === rel && j === i) continue;
        partners.push([rel2, files[rel2][0][j].line]);
        if (rel2 !== rel) {
          const pk = rel + "\x00" + rel2;
          if (!linesAb.has(pk)) linesAb.set(pk, new Set());
          const s = linesAb.get(pk);
          for (const ln of wl) s.add(ln);
        }
      }
      if (!regionSeed[rel]) regionSeed[rel] = [];
      regionSeed[rel].push([i, partners, kept.length, nfiles]);
    }
  }

  const result = {};
  for (const [rel, [toks]] of Object.entries(files)) {
    const perLineTotal = new Map();
    const perLineDup = new Map();
    for (let k = 0; k < toks.length; k++) {
      const ln = toks[k].line;
      perLineTotal.set(ln, (perLineTotal.get(ln) || 0) + 1);
      if (dupTokens[rel][k]) perLineDup.set(ln, (perLineDup.get(ln) || 0) + 1);
    }
    let dupLines = Array.from(perLineTotal.keys())
      .filter((l) => (perLineDup.get(l) || 0) >= 0.6 * perLineTotal.get(l) && perLineTotal.get(l) >= 2)
      .sort((a, b) => a - b);

    let regions = [];
    let cur = null;
    for (const l of dupLines) {
      if (cur && l - cur[1] <= 2) cur[1] = l;
      else {
        if (cur) regions.push(cur);
        cur = [l, l];
      }
    }
    if (cur) regions.push(cur);
    regions = regions.filter((r) => r[1] - r[0] + 1 >= MIN_REGION_LINES);
    const keep = new Set();
    for (const [s, e] of regions) for (const l of dupLines) if (l >= s && l <= e) keep.add(l);
    dupLines = Array.from(keep).sort((a, b) => a - b);

    const seeds = (regionSeed[rel] || []).sort((a, b) => a[0] - b[0]);
    const outRegions = regions.map(([s, e]) => {
      const partners = {};
      let spread = 1;
      let nfMax = 1;
      for (const [i, plist, cnt, nf] of seeds) {
        const ln = toks[i].line;
        if (ln >= s && ln <= e) {
          if (cnt > spread) spread = cnt;
          if (nf > nfMax) nfMax = nf;
          for (const [rel2, l2] of plist) if (partners[rel2] === undefined) partners[rel2] = l2;
        }
      }
      return {
        start: s, end: e, spread, files: nfMax,
        partners: Object.entries(partners).slice(0, 5).map(([file, line]) => ({ file, line })),
      };
    });
    result[rel] = { dup_lines: dupLines, regions: outRegions };
  }

  const pairs = {};
  for (const [pk, ls] of linesAb.entries()) pairs[pk] = ls.size;
  return [result, pairs];
}

// ============================================================================
// smells.py
// ============================================================================
const BOILERPLATE = new Set([
  "tablename", "rules", "attributelabels", "scenarios", "behaviors", "search", "getdb",
  "fields", "extrafields", "init", "formname",
]);

function tier(val, tiers) {
  for (const [th, p] of tiers) if (val >= th) return p;
  return null;
}

function makeFinding(smell, cls, base, conf, measure, evidence, methods = [], lines = [], extra = null) {
  const f = {
    smell, class: cls.fqcn, base, confidence: conf, measure,
    evidence: evidence.slice(0, 12), methods: methods.slice(0, 20), lines: lines.slice(0, 20),
    refactorings: SMELL_INDEX[smell].refactorings,
  };
  if (extra) Object.assign(f, extra);
  return f;
}

function compressLines(lines) {
  const uniq = Array.from(new Set(lines)).sort((a, b) => a - b);
  const out = [];
  for (const l of uniq) {
    if (out.length && l - out[out.length - 1][1] <= 1) out[out.length - 1][1] = l;
    else out.push([l, l]);
  }
  return out;
}

function isDataClass(d) {
  const ms = d.methods;
  if (ms.length < 3 || d.kind !== "class") return false;
  let boiler = 0;
  for (const m of ms) {
    const ln = m.name.toLowerCase();
    if (
      BOILERPLATE.has(ln) || m.accessor ||
      (ln.startsWith("get") && m.own_calls.some((c) => ["hasone", "hasmany"].includes(c.toLowerCase())))
    ) boiler++;
  }
  return boiler / ms.length >= 0.8 && d.wmc <= 40;
}

function combinations3(arr) {
  const out = [];
  for (let i = 0; i < arr.length; i++)
    for (let j = i + 1; j < arr.length; j++)
      for (let k = j + 1; k < arr.length; k++)
        out.push([arr[i], arr[j], arr[k]]);
  return out;
}

function detectAllSmells(classes, dup, pairLines, fileToClass) {
  const findings = [];
  const allCalled = new Set();
  for (const d of Object.values(classes)) {
    for (const m of d.methods) {
      for (const c of m.called) allCalled.add(c.toLowerCase());
      for (const c of m.own_calls) allCalled.add(c.toLowerCase());
    }
  }

  for (const d of Object.values(classes)) {
    const info = dup[d.file] || { dup_lines: [], regions: [] };
    const dupLines = info.dup_lines.filter((l) => l >= d.line && l <= d.end_line);
    d.dup_lines = dupLines.length;
    d.dup_pct = d.sloc ? Math.round((100.0 * dupLines.length / d.sloc) * 10) / 10 : 0.0;
    d.dup_line_set = dupLines;
    d.clone_regions = info.regions.filter((r) => r.start >= d.line && r.start <= d.end_line);
    const partners = [];
    for (const [pk, cnt] of Object.entries(pairLines)) {
      const [a, b] = pk.split("\x00");
      if (a === d.file && fileToClass[b]) partners.push([fileToClass[b], cnt]);
    }
    partners.sort((a, b) => b[1] - a[1]);
    d.clone_partners = partners.slice(0, 6).map(([c, n]) => ({ class: c, lines: n }));
    for (const m of d.methods) {
      m.dup_lines = dupLines.filter((l) => l >= m.line && l <= m.end_line).length;
    }
    classFindings(d, findings, allCalled);
  }
  crossClass(classes, findings, pairLines, fileToClass);
  return findings;
}

function classFindings(d, out, allCalled) {
  const ms = d.methods;

  // Duplicated Code
  let p = null;
  if (d.dup_pct >= 50 && d.dup_lines >= 250) p = 1;
  else if (d.dup_pct >= 50 || (d.dup_pct >= 35 && d.dup_lines >= 100)) p = 2;
  else p = tier(d.dup_pct, [[20, 3], [10, 4], [5, 5]]);
  if (p === null && d.dup_lines >= 10) p = 5;
  if (p) {
    const ev = [`${d.dup_lines} of ${d.sloc} source lines (${d.dup_pct.toFixed(1)}%) are part of a clone`];
    for (const pt of d.clone_partners.slice(0, 3)) ev.push(`shares ${pt.lines} lines with ${pt.class}`);
    for (const r of [...d.clone_regions].sort((a, b) => (b.end - b.start) - (a.end - a.start)).slice(0, 4)) {
      ev.push(`clone lines ${r.start}-${r.end} (${r.spread} places)`);
    }
    out.push(makeFinding(
      "duplicated-code", d, p, "high",
      `${d.dup_pct.toFixed(1)}% duplicated (${d.dup_lines} lines)`, ev,
      [...ms].sort((a, b) => b.dup_lines - a.dup_lines).filter((m) => m.dup_lines > 5).map((m) => m.name),
      d.clone_regions.map((r) => [r.start, r.end])
    ));
  }

  // Long Method
  const flagged = [];
  for (const m of ms) {
    if (m.abstract) continue;
    let mp = null;
    if (m.sloc >= 250 || m.cc >= 40) mp = 1;
    else if (m.sloc >= 120 || m.cc >= 25) mp = 2;
    else if (m.sloc >= 60 || m.cc >= 15) mp = 3;
    else if (m.sloc >= 30 || m.cc >= 10) mp = 4;
    else if (m.sloc >= 25) mp = 5;
    if (mp) { m.long_prio = mp; flagged.push([mp, m]); }
  }
  if (flagged.length) {
    let worst = Math.min(...flagged.map((x) => x[0]));
    if (flagged.length >= 8 && worst > 1) worst--;
    flagged.sort((a, b) => (a[0] !== b[0] ? a[0] - b[0] : b[1].sloc - a[1].sloc));
    const ev = flagged.slice(0, 8).map(([, m]) => `${m.name}: ${m.sloc} SLOC, CC ${m.cc}, nesting ${m.maxdepth}`);
    out.push(makeFinding(
      "long-method", d, worst, "high",
      `${flagged.length} long methods, longest ${Math.max(...flagged.map(([, m]) => m.sloc))} SLOC, max CC ${d.max_cc}`,
      ev, flagged.map(([, m]) => m.name), flagged.map(([, m]) => [m.line, m.end_line])
    ));
  }

  // Large Class
  const cands = [];
  for (const [th, pr] of [[1500, 1], [800, 2], [500, 3], [300, 4]]) { if (d.sloc >= th) { cands.push(pr); break; } }
  for (const [th, pr] of [[250, 1], [100, 2], [50, 3]]) { if (d.wmc >= th) { cands.push(pr); break; } }
  for (const [th, pr] of [[40, 2], [25, 3], [15, 4]]) { if (d.nom >= th) { cands.push(pr); break; } }
  if (cands.length) {
    out.push(makeFinding(
      "large-class", d, Math.min(...cands), "high",
      `SLOC ${d.sloc} / NOM ${d.nom} / WMC ${d.wmc}`,
      [`SLOC ${d.sloc}, ${d.nom} methods (${d.npm} public), ${d.nof} fields, WMC ${d.wmc}, LCOM4 ${d.lcom4_stateful}`]
    ));
  }

  // Long Parameter List
  const lp = ms.filter((m) => m.nparams >= 4).map((m) => [m.nparams, m]);
  if (lp.length) {
    const mx = Math.max(...lp.map((x) => x[0]));
    const pr = mx >= 7 ? 2 : (mx >= 5 ? 3 : 4);
    lp.sort((a, b) => b[0] - a[0]);
    out.push(makeFinding(
      "long-parameter-list", d, pr, "high",
      `max ${mx} parameters, ${lp.length} methods with >= 4`,
      lp.slice(0, 8).map(([n, m]) => `${m.name}(${n} params)`),
      lp.map(([, m]) => m.name), lp.map(([, m]) => [m.line, m.line])
    ));
  }

  // Primitive Obsession
  let pr = tier(d.arr_keys, [[150, 2], [60, 3], [25, 4], [10, 5]]);
  if (pr) {
    const top = [...ms].sort((a, b) => b.arr_keys - a.arr_keys).slice(0, 5).filter((m) => m.arr_keys);
    out.push(makeFinding(
      "primitive-obsession", d, pr, "medium",
      `${d.arr_keys} string-key array reads`,
      top.map((m) => `${m.name}: ${m.arr_keys} array-key reads`),
      top.map((m) => m.name)
    ));
  }

  // Data Clumps
  const clump = new Map();
  const where = new Map();
  for (const m of ms) {
    const names = Array.from(new Set(m.param_names || [])).sort();
    if (names.length >= 3) {
      for (const combo of combinations3(names)) {
        const k = combo.join("\x00");
        clump.set(k, (clump.get(k) || 0) + 1);
        if (!where.has(k)) where.set(k, []);
        where.get(k).push(m.name);
      }
    }
  }
  if (clump.size) {
    let bestK = null, bestCnt = 0;
    for (const [k, cnt] of clump.entries()) if (cnt > bestCnt) { bestCnt = cnt; bestK = k; }
    pr = tier(bestCnt, [[10, 3], [6, 4], [4, 5]]);
    if (pr) {
      const combo = bestK.split("\x00");
      out.push(makeFinding(
        "data-clumps", d, pr, "medium",
        `(${combo.map((c) => "$" + c).join(", ")}) repeated in ${bestCnt} methods`,
        [`$${combo.join("/$")} travel together in ${bestCnt} signatures`],
        where.get(bestK)
      ));
    }
  }

  // Switch Statements / Repeated conditionals
  const reps = d.cond_repeats;
  const repVals = Object.values(reps);
  const worstRep = repVals.length ? Math.max(...repVals) : 0;
  const totalRep = repVals.reduce((s, x) => s + x, 0);
  const metric = Math.max(worstRep, Math.floor(totalRep / 3));
  pr = tier(metric, [[30, 2], [15, 3], [6, 4], [3, 5]]);
  if (pr === null && d.switches) pr = 5;
  if (pr) {
    const ev = Object.entries(reps).sort((a, b) => b[1] - a[1]).slice(0, 5).map(([c, n]) => `${n}x  ${c.slice(0, 90)}`);
    if (d.switches) ev.push(`${d.switches} switch statement(s)`);
    out.push(makeFinding(
      "switch-statements", d, pr, repVals.length ? "high" : "medium",
      `${repVals.length} repeated literal conditions (max ${worstRep}x), ${d.switches} switch`, ev
    ));
  }

  // Temporary Field
  if (d.fields.length >= 3 && d.temp_fields.length) {
    pr = d.temp_fields.length >= 3 ? 4 : 5;
    out.push(makeFinding(
      "temporary-field", d, pr, "low",
      `${d.temp_fields.length} fields used by a single method`,
      d.temp_fields.map((f) => `$this->${f}`)
    ));
  }

  // Divergent Change
  pr = null;
  const why = [];
  if (d.lcom4_stateful >= 3 && d.nom >= 6) {
    pr = d.lcom4_stateful >= 5 ? 2 : 3;
    why.push(`LCOM4 = ${d.lcom4_stateful} field-cohesive method groups`);
    for (const g of d.lcom_groups.slice(0, 3)) why.push("group: " + g.slice(0, 5).join(", "));
  }
  if (d.ce_app >= 20 && d.nom >= 20) {
    pr = pr === null ? 2 : Math.min(pr, 2);
    why.push(`${d.ce_app} project collaborators across ${d.nom} methods`);
  }
  if (pr) out.push(makeFinding("divergent-change", d, pr, "low", why[0], why));

  // Lazy Class
  if (d.kind === "class" && d.wmc <= 4 && d.nom <= 4 && d.sloc <= 30 && !isDataClass(d) && d.ca <= 2 && d.name !== "Task") {
    out.push(makeFinding(
      "lazy-class", d, 5, "medium", `SLOC ${d.sloc}, NOM ${d.nom}`,
      [`Very small class: ${d.nom} methods, ${d.sloc} SLOC, used by ${d.ca} classes`]
    ));
  }

  // Speculative Generality
  const dead = ms.filter((m) => (m.vis === "private" || m.vis === "protected") && !allCalled.has(m.name.toLowerCase()) && !m.name.startsWith("__")).map((m) => m.name);
  const up = ms.filter((m) => !m.abstract && !["beforeaction", "rules", "behaviors"].includes(m.name.toLowerCase()))
    .reduce((s, m) => s + m.unused_params.length, 0);
  const ul = ms.reduce((s, m) => s + m.unused_locals.length, 0);
  if (dead.length + up + ul >= 3) {
    pr = (dead.length >= 3 || up >= 10) ? 4 : 5;
    const ev = [];
    if (dead.length) ev.push("unused private/protected methods: " + dead.slice(0, 6).join(", "));
    if (up) {
      ev.push(`${up} unused parameters`);
      for (const m of ms) {
        if (m.unused_params.length) ev.push(`${m.name}(${m.unused_params.map((x) => "$" + x).join(", ")})`);
        if (ev.length > 8) break;
      }
    }
    if (ul) ev.push(`${ul} assigned-but-never-read local variables`);
    out.push(makeFinding(
      "speculative-generality", d, pr, "medium",
      `${dead.length} dead methods, ${up} unused params, ${ul} unused locals`, ev, dead
    ));
  }

  // Data Class
  if (isDataClass(d)) {
    pr = d.public_fields.length ? 4 : 5;
    const cnt = ms.filter((m) => m.accessor || BOILERPLATE.has(m.name.toLowerCase())).length;
    out.push(makeFinding(
      "data-class", d, pr, "medium",
      `${cnt} of ${ms.length} methods are accessors/boilerplate`,
      ["ActiveRecord-style model: data + framework hooks, behaviour lives elsewhere"]
    ));
  }

  // Comments
  const ccLines = d.commented_code_lines;
  pr = tier(ccLines, [[200, 2], [100, 3], [40, 4], [10, 5]]);
  if (pr === null && d.comment_ratio >= 0.3 && d.comment_lines >= 20) pr = 5;
  if (pr) {
    out.push(makeFinding(
      "comments", d, pr, "medium",
      `${ccLines} commented-out code lines (comment ratio ${Math.round(d.comment_ratio * 100)}%)`,
      [`${d.comment_lines} comment lines in total, ${ccLines} look like code`],
      [], compressLines(d.commented_code_ranges)
    ));
  }

  // Feature Envy
  const fe = ms.filter((m) => m.atfd >= 5 && m.laa < 0.33 && !m.abstract);
  if (fe.length) {
    let worst = Math.max(...fe.map((m) => m.atfd)) >= 8 ? 3 : 4;
    if (fe.length >= 5 && worst > 1) worst--;
    fe.sort((a, b) => b.atfd - a.atfd);
    out.push(makeFinding(
      "feature-envy", d, worst, "medium",
      `${fe.length} methods; worst ATFD ${fe[0].atfd}`,
      fe.slice(0, 8).map((m) => `${m.name}: ATFD ${m.atfd}, LAA ${m.laa.toFixed(2)}, ${m.fdp} foreign providers`),
      fe.map((m) => m.name), fe.map((m) => [m.line, m.end_line])
    ));
  }

  // Message Chains
  const ch = [];
  for (const m of ms) for (const c of m.chains) ch.push([m, c]);
  if (ch.length) {
    pr = ch.length >= 10 ? 3 : (ch.length >= 3 ? 4 : 5);
    out.push(makeFinding(
      "message-chains", d, pr, "medium",
      `${ch.length} chains of >= 3 non-fluent hops`,
      ch.slice(0, 6).map(([m, c]) => `${m.name} line ${c.line}: ${c.root}->${c.hops.slice(0, 5).join("->")}`),
      Array.from(new Set(ch.map(([m]) => m.name))).sort(),
      ch.map(([, c]) => [c.line, c.line])
    ));
  }

  // Middle Man
  const cand = ms.filter((m) => !m.abstract && !m.accessor && m.name.toLowerCase() !== "__construct");
  const dele = cand.filter((m) => m.delegate);
  if (dele.length >= 3 && cand.length && dele.length / cand.length >= 0.5) {
    const ratio = dele.length / cand.length;
    out.push(makeFinding(
      "middle-man", d, ratio >= 0.8 ? 3 : 4, "medium",
      `${dele.length} of ${cand.length} methods only delegate`,
      dele.slice(0, 8).map((m) => m.name), dele.map((m) => m.name)
    ));
  }

  // Global Data
  const g = d.yii_app + d.globals + d.static_props.length;
  pr = tier(g, [[15, 3], [6, 4], [3, 5]]);
  if (pr) {
    out.push(makeFinding(
      "global-data", d, pr, "medium",
      `${d.yii_app} Yii::$app uses, ${d.globals + d.static_props.length} global/static`,
      ["Reads the global Yii::$app registry directly (hidden dependency)"]
    ));
  }

  // Mysterious Name
  const crSet = new Set();
  for (const m of ms) for (const v of m.cryptic) crSet.add(`${m.name}\x00${v}`);
  const versioned = ms.filter((m) => /V\d+$/.test(m.name)).map((m) => m.name);
  const totalMn = crSet.size + versioned.length;
  pr = tier(totalMn, [[40, 4], [5, 5]]);
  if (pr) {
    const names = Array.from(new Set(Array.from(crSet).map((x) => x.split("\x00")[1]))).sort();
    out.push(makeFinding(
      "mysterious-name", d, pr, "low",
      `${names.length} cryptic variables, ${versioned.length} versioned methods`,
      ["variables: " + names.slice(0, 12).map((n) => "$" + n).join(", "), "versioned methods: " + versioned.slice(0, 8).join(", ")],
      versioned
    ));
  }
}

function layerName(d) {
  const ns = d.namespace;
  if (ns.endsWith("models")) return "models";
  if (ns.endsWith("kkp")) return "library.kkp";
  if (ns.endsWith("jurnal")) return "library.jurnal";
  if (ns.endsWith("library")) return "library.document";
  const parts = ns.split("\\");
  return parts[parts.length - 1];
}

function crossClass(classes, findings, pairLines, fileToClass) {
  const by = classes;
  // Shotgun surgery
  for (const d of Object.values(classes)) {
    const spread = d.clone_regions.length ? Math.max(...d.clone_regions.map((r) => r.files || 1)) : 0;
    let pr = null;
    const why = [];
    if (spread >= 8) pr = 3;
    else if (spread >= 4) pr = 4;
    if (pr) why.push(`a duplicated block is copied across ${spread} different classes - a fix must be repeated in each`);
    if (d.ca >= 12) {
      if (pr === null) pr = 4;
      why.push(`${d.ca} analysed classes depend on it`);
    }
    if (pr) findings.push(makeFinding("shotgun-surgery", d, pr, "low", why[0], why));
  }
  // Inappropriate intimacy
  for (const [fq, d] of Object.entries(classes)) {
    const mutual = d.out_refs.filter((o) => by[o] && by[o].out_refs.includes(fq));
    if (mutual.length >= 2) {
      findings.push(makeFinding(
        "inappropriate-intimacy", d, 5, "low",
        `mutual references with ${mutual.length} classes`,
        mutual.slice(0, 8).map((o) => `${d.name} <-> ${by[o].name}`)
      ));
    }
  }
  // Refused bequest
  for (const d of Object.values(classes)) {
    for (const par of d.extends) {
      if (by[par]) {
        const pd = by[par];
        const members = new Set([
          ...pd.methods.filter((m) => m.vis !== "private").map((m) => m.name.toLowerCase()),
          ...pd.fields.map((f) => f.toLowerCase()),
        ]);
        const used = new Set();
        for (const m of d.methods) {
          for (const x of m.own_calls) used.add(x.toLowerCase());
          for (const x of m.props) used.add(x.toLowerCase());
        }
        const shared = Array.from(used).some((u) => members.has(u));
        if (members.size >= 3 && !shared) {
          findings.push(makeFinding(
            "refused-bequest", d, 4, "low",
            `uses none of the ${members.size} inherited members of ${pd.name}`,
            [`${d.name} extends ${pd.name} but never calls or reads its members`]
          ));
        }
      }
    }
  }
  // Alternative classes
  const alt = {};
  for (const [pk, cnt] of Object.entries(pairLines)) {
    const [a, b] = pk.split("\x00");
    const ca = fileToClass[a], cb = fileToClass[b];
    if (!ca || !cb || ca === cb) continue;
    const da = by[ca], db = by[cb];
    if (da.extends.includes(cb) || db.extends.includes(ca)) continue;
    const small = Math.min(da.sloc, db.sloc);
    if (small < 40 || cnt < 0.3 * small) continue;
    const na = new Set(da.methods.map((m) => m.name.toLowerCase()));
    const nb = new Set(db.methods.map((m) => m.name.toLowerCase()));
    const unionSz = new Set([...na, ...nb]).size;
    let interSz = 0;
    for (const x of na) if (nb.has(x)) interSz++;
    const jac = unionSz ? interSz / unionSz : 1;
    if (jac < 0.4 && Math.min(na.size, nb.size) >= 4) {
      if (!alt[ca]) alt[ca] = [];
      alt[ca].push([cb, cnt, jac]);
    }
  }
  for (const [ca, lst] of Object.entries(alt)) {
    lst.sort((a, b) => b[1] - a[1]);
    findings.push(makeFinding(
      "alternative-classes", by[ca], 4, "low",
      `${lst.length} look-alike classes, best match ${by[lst[0][0]].name} (${lst[0][1]} shared lines, name overlap ${lst[0][2].toFixed(2)})`,
      lst.slice(0, 6).map(([c, n, j]) => `${by[c].fqcn}: ${n} shared lines, method-name overlap ${j.toFixed(2)}`)
    ));
  }
  // Parallel layers / hierarchies
  const fam = {};
  for (const [fq, d] of Object.entries(classes)) {
    let key = d.name;
    for (const pre of ["KKP", "Jurnal"]) {
      if (key.startsWith(pre) && key.length > pre.length) key = key.slice(pre.length);
    }
    key = key.replace(/(V\d+|Sap)$/, "");
    if (key === "Amor") key = "Amortisasi";
    if (!fam[key]) fam[key] = [];
    fam[key].push(fq);
  }
  for (const [key, members] of Object.entries(fam)) {
    const layers = new Set(members.map((m) => layerName(classes[m])));
    if (key && members.length >= 3 && layers.size >= 3) {
      for (const m of members) {
        findings.push(makeFinding(
          "parallel-hierarchies", classes[m], members.length >= 5 ? 3 : 4, "medium",
          `concept '${key}' replicated in ${members.length} classes / ${layers.size} layers`,
          [members.map((x) => `${classes[x].name} (${layerName(classes[x])})`).sort().join(", ")],
          [], [], { family: key }
        ));
      }
    }
  }
}

// ============================================================================
// docs.py
// ============================================================================
function tagsFor(fqcn) {
  const tags = [];
  const notes = {};
  if (fqcn.startsWith("App\\Http\\Controllers\\")) {
    const sub = fqcn.slice("App\\Http\\Controllers\\".length);
    const area = sub.includes("\\") ? sub.split("\\")[0] : "Shared";
    tags.push("CONTROLLER");
    notes.CONTROLLER = `HTTP controller (${area})`;
  } else if (fqcn.startsWith("App\\Http\\Middleware\\")) {
    tags.push("CONTROLLER");
    notes.CONTROLLER = "HTTP middleware";
  } else if (fqcn.startsWith("App\\Models\\")) {
    tags.push("MODEL");
    notes.MODEL = "Eloquent model";
  } else if (fqcn.startsWith("App\\Enums\\")) {
    tags.push("MODEL");
    notes.MODEL = "Domain enum";
  } else if (fqcn.startsWith("App\\Services\\")) {
    const sub = fqcn.slice("App\\Services\\".length);
    const area = sub.includes("\\") ? sub.split("\\")[0] : "Domain";
    tags.push("SERVICE");
    notes.SERVICE = `Application service (${area})`;
  } else if (fqcn.startsWith("App\\Exports\\")) {
    tags.push("SERVICE");
    notes.SERVICE = "Excel export sheet / workbook";
  } else if (fqcn.startsWith("App\\Http\\Requests\\")) {
    tags.push("SUPPORT");
    notes.SUPPORT = "FormRequest validation";
  } else if (fqcn.startsWith("App\\Console\\Commands\\")) {
    tags.push("SUPPORT");
    notes.SUPPORT = "Artisan console command";
  } else if (fqcn.startsWith("App\\Notifications\\")) {
    tags.push("SUPPORT");
    notes.SUPPORT = "Notification";
  } else if (fqcn.startsWith("App\\DataTransferObjects\\")) {
    tags.push("SUPPORT");
    notes.SUPPORT = "Data transfer object (DTO)";
  } else if (fqcn.startsWith("App\\Support\\")) {
    tags.push("SUPPORT");
    notes.SUPPORT = "Support helper";
  } else if (fqcn.startsWith("App\\Providers\\")) {
    tags.push("SUPPORT");
    notes.SUPPORT = "Service provider";
  } else if (fqcn.startsWith("App\\View\\")) {
    tags.push("SUPPORT");
    notes.SUPPORT = "Blade view component";
  } else {
    tags.push("SUPPORT");
    notes.SUPPORT = "Application class";
  }
  return [tags, notes];
}

// ============================================================================
// build.py
// ============================================================================
function gitCmd(args) {
  try {
    return execFileSync("git", ["-C", ROOT, ...args], { stdio: ["ignore", "pipe", "ignore"] }).toString("utf8").trim();
  } catch {
    return "";
  }
}

function repoSlug() {
  let url = gitCmd(["config", "--get", "remote.origin.url"]);
  if (url.endsWith(".git")) url = url.slice(0, -4);
  if (url.includes("github.com")) return url.split("github.com")[1].replace(/^[:/]+/, "");
  return "TUBES-PPL-KELA/HasilLaut-Project";
}

const SOURCE_COMMIT = process.env.GITHUB_SHA || gitCmd(["rev-parse", "HEAD"]) || "unknown";
const SOURCE_REPO = process.env.GITHUB_REPOSITORY || repoSlug();
const SOURCE_BRANCH = process.env.GITHUB_REF_NAME || gitCmd(["rev-parse", "--abbrev-ref", "HEAD"]) || "main";

const parsed = loadCorpus();
const [classes] = buildClasses(parsed);
const [dup, pairLines] = detectClones(parsed);
const fileToClass = {};
for (const [fq, d] of Object.entries(classes)) fileToClass[d.file] = fq;
const findings = detectAllSmells(classes, dup, pairLines, fileToClass);

for (const [fq, d] of Object.entries(classes)) {
  const [tags, notes] = tagsFor(fq);
  d.docs = tags;
  d.doc_notes = notes;
  d.hot = tags.filter((t) => t !== "SUPPORT").length >= 2 || d.ca >= 8;
}

const byClass = {};
findings.forEach((f, i) => {
  const d = classes[f.class];
  let p = f.base;
  const notes = [];
  if (d.hot && p >= 3) {
    p--;
    notes.push(`raised one level: class is central (${
      d.docs.filter((t) => t !== "SUPPORT").length >= 2 ? "referenced by both documents" : `fan-in ${d.ca}`
    })`);
  }
  if (f.confidence === "low" && p < 3) {
    p = 3;
    notes.push("capped at P3: static proxy with low confidence");
  } else if (f.confidence === "medium" && p < 2) {
    p = 2;
    notes.push("capped at P2: heuristic detector");
  }
  f.priority = p;
  f.adjust = notes;
  f.id = "F" + String(i + 1).padStart(3, "0");
  if (!byClass[f.class]) byClass[f.class] = [];
  byClass[f.class].push(f);
});

for (const [fq, d] of Object.entries(classes)) {
  const fsList = byClass[fq] || [];
  d.findings = [...fsList]
    .sort((a, b) => (a.priority !== b.priority ? a.priority - b.priority : a.smell.localeCompare(b.smell)))
    .map((f) => f.id);
  d.worst = fsList.length ? Math.min(...fsList.map((f) => f.priority)) : 6;
  d.risk = fsList.reduce((s, f) => s + WEIGHT[f.priority], 0);
  const cnt = {};
  for (const f of fsList) cnt[f.priority] = (cnt[f.priority] || 0) + 1;
  d.prio_counts = { 1: cnt[1] || 0, 2: cnt[2] || 0, 3: cnt[3] || 0, 4: cnt[4] || 0, 5: cnt[5] || 0 };
  d.smell_ids = Array.from(new Set(fsList.map((f) => f.smell))).sort();
}

// Package metrics
const pk = {};
for (const [fq, d] of Object.entries(classes)) {
  if (!pk[d.namespace]) pk[d.namespace] = [];
  pk[d.namespace].push(fq);
}
const packages = Object.keys(pk).sort().map((ns) => {
  const members = pk[ns];
  const mset = new Set(members);
  const caSet = new Set();
  const ceApp = new Set();
  const ceAll = new Set();
  for (const fq of members) {
    const d = classes[fq];
    for (const o of d.out_refs) {
      if (mset.has(o)) continue;
      ceAll.add(o);
      if (o.toLowerCase().startsWith("app\\")) ceApp.add(o);
    }
    for (const u of d.used_by) if (!mset.has(u)) caSet.add(u);
  }
  const na = members.filter((m) => classes[m].abstract).length;
  const A = na / members.length;
  const ce = ceApp.size;
  const I = caSet.size + ce ? ce / (caSet.size + ce) : 0.0;
  const ceT = ceAll.size;
  const It = caSet.size + ceT ? ceT / (caSet.size + ceT) : 0.0;
  const dependsOn = new Set();
  for (const m of members) for (const o of classes[m].out_refs) if (classes[o] && classes[o].namespace !== ns) dependsOn.add(classes[o].namespace);
  const r2 = (v) => Math.round(v * 100) / 100;
  return {
    name: ns, classes: members.length, abstract: na,
    sloc: members.reduce((s, m) => s + classes[m].sloc, 0),
    ca: caSet.size, ce_app: ce, ce_total: ceT,
    I: r2(I), I_total: r2(It), A: r2(A), D: r2(Math.abs(A + I - 1)), D_total: r2(Math.abs(A + It - 1)),
    members: [...members].sort(),
    worst: Math.min(...members.map((m) => classes[m].worst)),
    risk: members.reduce((s, m) => s + classes[m].risk, 0),
    depends_on: Array.from(dependsOn).sort(),
  };
});

function compactMethod(m) {
  return {
    name: m.name, vis: m.vis, static: m.static, abstract: m.abstract,
    line: m.line, end: m.end_line, sloc: m.sloc, cc: m.cc,
    params: m.nparams, depth: m.maxdepth, atfd: m.atfd, laa: m.laa,
    fdp: m.fdp, dup: m.dup_lines || 0, arr: m.arr_keys, long: m.long_prio || 0,
    unused: m.unused_params, chains: m.chains.length, switch: m.switches,
  };
}

const KEEP_KEYS = [
  "fqcn", "name", "namespace", "kind", "abstract", "file", "line", "end_line",
  "extends", "implements", "loc", "sloc", "comment_lines", "commented_code_lines",
  "comment_ratio", "nom", "npm", "nof", "nconst", "wmc", "max_cc", "avg_cc",
  "rfc", "lcom1", "lcom4", "lcom4_stateful", "dit", "dit_app", "noc", "cbo", "ca",
  "ce", "ce_app", "dup_lines", "dup_pct", "worst", "risk", "prio_counts", "docs",
  "doc_notes", "hot", "findings", "smell_ids", "arr_keys", "yii_app",
  "max_method_sloc", "lcom_groups", "fields", "public_fields", "traits",
];

const classRecords = Object.keys(classes).sort().map((fq) => {
  const d = classes[fq];
  const rec = {};
  for (const k of KEEP_KEYS) rec[k] = d[k];
  rec.out_refs = d.out_refs.filter((o) => Boolean(classes[o]));
  rec.external_refs = d.out_refs.filter((o) => !classes[o]);
  rec.used_by = d.used_by;
  rec.clone_partners = d.clone_partners;
  rec.clone_regions = d.clone_regions;
  rec.package = d.namespace;
  rec.methods = d.methods.map(compactMethod);
  rec.commented_code_ranges = compressLines(d.commented_code_ranges);
  return rec;
});

const edges = [];
for (const [fq, d] of Object.entries(classes)) {
  for (const o of d.out_refs) if (classes[o]) edges.push([fq, o]);
}

const tot = {
  classes: Object.keys(classes).length,
  files: parsed.length,
  sloc: Object.values(classes).reduce((s, d) => s + d.sloc, 0),
  methods: Object.values(classes).reduce((s, d) => s + d.nom, 0),
  wmc: Object.values(classes).reduce((s, d) => s + d.wmc, 0),
  findings: findings.length,
};

const prioTot = {};
const smellTot = {};
for (const f of findings) {
  prioTot[f.priority] = (prioTot[f.priority] || 0) + 1;
  if (!smellTot[f.smell]) smellTot[f.smell] = {};
  smellTot[f.smell][f.priority] = (smellTot[f.smell][f.priority] || 0) + 1;
}

const smellCatalog = SMELLS.map((s) => {
  const bp = smellTot[s.id] || {};
  const byP = { 1: bp[1] || 0, 2: bp[2] || 0, 3: bp[3] || 0, 4: bp[4] || 0, 5: bp[5] || 0 };
  const count = Object.values(byP).reduce((a, b) => a + b, 0);
  const clsCount = new Set(findings.filter((f) => f.smell === s.id).map((f) => f.class)).size;
  return { ...s, count, by_priority: byP, classes: clsCount };
});

const now = new Date();
const generated = now.toISOString().slice(0, 16).replace("T", " ") + " UTC";

const meta = {
  generated,
  repo: SOURCE_REPO,
  branch: SOURCE_BRANCH,
  commit: SOURCE_COMMIT,
  documents: ["CONTROLLER", "MODEL", "SERVICE", "SUPPORT"],
  priority_legend: Object.fromEntries(
    Object.entries(PRIORITY_LEGEND).map(([k, [label, meaning]]) => [k, { label, meaning }])
  ),
  totals: tot,
  priority_totals: { 1: prioTot[1] || 0, 2: prioTot[2] || 0, 3: prioTot[3] || 0, 4: prioTot[4] || 0, 5: prioTot[5] || 0 },
  thresholds: {
    wmc: [20, 50], cbo: [10, 20], rfc: [50, 100], dit: [3, 5], noc: [5, 10],
    lcom4: [2, 4], sloc: [300, 800], nom: [15, 30], cc: [10, 25], dup_pct: [10, 30],
  },
};

fs.mkdirSync(OUT, { recursive: true });
const analysis = { meta, classes: classRecords, findings, packages, smells: smellCatalog, edges };
fs.writeFileSync(path.join(OUT, "data.js"), "window.ANALYSIS = " + JSON.stringify(analysis) + ";\n", "utf8");

const sources = {};
for (const [rel, text] of parsed) sources[rel] = text;
fs.writeFileSync(path.join(OUT, "sources.js"), "window.SOURCES = " + JSON.stringify(sources) + ";\n", "utf8");

// Console report
console.log(`classes ${tot.classes} sloc ${tot.sloc} findings ${tot.findings}`);
console.log("by priority", meta.priority_totals);
for (const s of smellCatalog) {
  if (s.count) {
    console.log(`${s.id.padEnd(28)} ${String(s.count).padStart(3)} findings in ${String(s.classes).padStart(2)} classes  ${JSON.stringify(s.by_priority)}`);
  }
}
console.log();
for (const rec of [...classRecords].sort((a, b) => b.risk - a.risk).slice(0, 15)) {
  console.log(
    `${rec.fqcn.slice(0, 42).padEnd(42)} risk ${String(rec.risk).padStart(3)} worst P${rec.worst}  sloc ${String(rec.sloc).padStart(4)} wmc ${String(rec.wmc).padStart(3)} cbo ${String(rec.cbo).padStart(3)} dup ${rec.dup_pct.toFixed(1).padStart(4)}%`
  );
}
console.log();
for (const p of packages) {
  console.log(
    `${p.name.padEnd(24)} n=${String(p.classes).padStart(2)} Ca=${String(p.ca).padStart(2)} Ce_app=${String(p.ce_app).padStart(2)} I=${p.I.toFixed(2)} A=${p.A.toFixed(2)} D=${p.D.toFixed(2)}`
  );
}
