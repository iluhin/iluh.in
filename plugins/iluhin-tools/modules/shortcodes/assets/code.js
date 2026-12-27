/*
 * Iluhin Shortcodes: the code block. Colours the syntax, selects, copies and downloads the code.
 * The colouring only wraps pieces of the text in spans, so what is copied is exactly what was typed.
 */
(() => {
  const STR = `"(?:\\\\.|[^"\\\\\\n])*"|'(?:\\\\.|[^'\\\\\\n])*'`;
  const NUM = "\\b(?:0x[\\da-f]+|\\d+(?:\\.\\d+)?)\\b";
  const words = (list) => `\\b(?:${list.replace(/ /g, "|")})\\b`;
  const C_COM = "\\/\\*[\\s\\S]*?\\*\\/|(?<![:\\\\])\\/\\/.*";
  const script = (keys, com = C_COM) => [["com", com], ["str", STR + "|`(?:\\\\.|[^`\\\\])*`"], ["num", NUM], ["key", words(keys)]];
  const JS = "async await break case catch class const continue default delete do else export extends false finally for from function if import in instanceof let new null of return static super switch this throw true try typeof undefined var void while yield";
  // language => [class, pattern without capturing groups], plus flags
  const RULES = {
    js: [script(JS)],
    php: [[["tag", "<\\?(?:php|=)?|\\?>"], ["var", "\\$\\w+"], ...script("abstract array as break case catch class const continue default do echo else elseif empty extends false final finally fn for foreach function global if implements include interface isset namespace new null print private protected public require require_once return static switch throw trait true try unset use while", C_COM + "|#.*")]],
    html: [[["com", "<!--[\\s\\S]*?-->"], ["tag", "<\\/?[a-zA-Z][\\w-]*|<![a-zA-Z]+|\\/?>"], ["attr", "[\\w:-]+(?==[\"'])"], ["str", "(?<==)(?:\"[^\"]*\"|'[^']*')"]]],
    css: [[["com", "\\/\\*[\\s\\S]*?\\*\\/"], ["str", STR], ["key", "@[\\w-]+|!important"], ["attr", "(?<=[{;\\s])[\\w-]+(?=\\s*:[^{}]*[;}])"], ["num", "#[\\da-f]{3,8}\\b|-?\\b\\d+(?:\\.\\d+)?(?:px|em|rem|%|vh|vw|s|ms|deg|fr)?"]]],
    json: [[["attr", "\"(?:\\\\.|[^\"\\\\])*\"(?=\\s*:)"], ["str", "\"(?:\\\\.|[^\"\\\\])*\""], ["num", "-?" + NUM], ["key", words("true false null")]]],
    bat: [[["com", "^\\s*(?:rem\\b|::).*"], ["str", "\"[^\"\\n]*\""], ["var", "%%?~?\\w+%?|![\\w]+!"], ["attr", "^\\s*:\\w+"], ["key", words("echo set setlocal endlocal if not exist else for in do goto call exit pause start cd copy move del mkdir rmdir choice timeout title color cls")]], "i"],
    vbs: [[["com", "'.*|^\\s*rem\\b.*"], ["str", "\"(?:\"\"|[^\"\\n])*\""], ["num", NUM], ["key", words("and call case class const dim do each else elseif end exit false for function if in loop new next not nothing or select set sub then to true wend while with on error resume")]], "i"],
    reg: [[["com", "^\\s*;.*"], ["tag", "^\\[.*\\]"], ["attr", "^(?:@|\"(?:\\\\.|[^\"\\\\])*\")(?==)"], ["str", "\"(?:\\\\.|[^\"\\\\])*\""], ["key", "^Windows Registry Editor.*|^REGEDIT4|\\b(?:dword|hex(?:\\([\\da-f]\\))?)(?=:)"]], "i"],
    sh: [[["com", "(?<![$\\w{])#.*"], ["str", STR], ["var", "\\$\\{[^}\\n]*\\}|\\$\\w+|\\$[@*#?]"], ["num", NUM], ["key", words("if then else elif fi for while do done case esac in function return echo exit export local read cd sudo")]]],
    ini: [[["com", "^\\s*[;#].*"], ["tag", "^\\s*\\[[^\\]\\n]*\\]"], ["attr", "^\\s*[^=\\[;#\\n]+(?==)"], ["str", STR], ["num", NUM]]],
    ps1: [[["com", "<#[\\s\\S]*?#>|#.*"], ["str", STR], ["var", "\\$[\\w:]+"], ["num", NUM], ["key", "\\b(?:Get|Set|New|Remove|Write|Invoke|Start|Stop|Add|Test)-\\w+|" + words("if else elseif foreach for while function param return try catch finally switch")]], "i"],
    py: [[["com", "#.*"], ["str", "\"\"\"[\\s\\S]*?\"\"\"|'''[\\s\\S]*?'''|" + STR], ["num", NUM], ["key", words("and as assert async await break class continue def del elif else except False finally for from global if import in is lambda None not or pass raise return True try while with yield")]]],
    sql: [[["com", "--.*|\\/\\*[\\s\\S]*?\\*\\/"], ["str", "'(?:''|[^'])*'"], ["num", NUM], ["key", words("select from where and or not null insert into values update set delete create table alter drop join left right inner on group by order limit as distinct primary key int varchar text")]], "i"],
  };

  /** [class or "", text] pieces that add up to the code. */
  const tokens = (code, lang) => {
    const rules = RULES[lang];
    if (!rules) return [["", code]];
    const [list, flags = ""] = rules;
    const re = new RegExp(list.map((r) => `(${r[1]})`).join("|"), "gm" + flags);
    const out = [];
    let at = 0;
    for (const m of code.matchAll(re)) {
      if (!m[0]) continue;
      if (m.index > at) out.push(["", code.slice(at, m.index)]);
      out.push([list[m.slice(1).findIndex((g) => g !== undefined)][0], m[0]]);
      at = m.index + m[0].length;
    }
    if (at < code.length) out.push(["", code.slice(at)]);
    return out;
  };

  /** The bytes of the downloaded file, in the line endings and encoding Windows tools expect. */
  const encode = (code, ext) => {
    const windows = ["bat", "cmd", "vbs", "reg", "ini", "ps1"].includes(ext);
    const text = (code + "\n").replace(/\n/g, windows ? "\r\n" : "\n");
    if (ext === "reg" || ext === "vbs") { // UTF-16LE: the only Unicode both read
      const bytes = new Uint8Array(2 + text.length * 2);
      bytes.set([0xff, 0xfe]);
      for (let i = 0; i < text.length; i++) {
        bytes[2 + i * 2] = text.charCodeAt(i) & 0xff;
        bytes[3 + i * 2] = text.charCodeAt(i) >> 8;
      }
      return bytes;
    }
    const utf8 = new TextEncoder().encode(text);
    return ext === "ps1" ? new Uint8Array([0xef, 0xbb, 0xbf, ...utf8]) : utf8;
  };

  if (typeof module !== "undefined") {
    module.exports = { tokens, encode };
    return;
  }

  const t = (s) => (window.ilusText && window.ilusText[s]) || s;

  document.querySelectorAll(".ilus-code").forEach((block) => {
    const el = block.querySelector("code");
    const code = el.textContent;
    // shortcut: a very long file is shown plain, so the page does not stall
    if (code.length > 60000) return;
    el.replaceChildren(...tokens(code, block.dataset.lang).map(([type, text]) => {
      if (!type) return document.createTextNode(text);
      const span = document.createElement("span");
      span.className = "ilus-t-" + type;
      span.textContent = text;
      return span;
    }));
  });

  const flash = (button, label) => {
    if (button.dataset.busy) return;
    button.dataset.busy = "1";
    const was = button.textContent;
    button.textContent = t(label);
    setTimeout(() => { button.textContent = was; delete button.dataset.busy; }, 1800);
  };

  document.addEventListener("click", async (e) => {
    const button = e.target.closest(".ilus-code button");
    if (!button) return;
    const block = button.closest(".ilus-code");
    const el = block.querySelector("code");
    if (button.dataset.ext) {
      const link = document.createElement("a");
      link.href = URL.createObjectURL(new Blob([encode(el.textContent, button.dataset.ext)], { type: "application/octet-stream" }));
      link.download = block.dataset.name + "." + button.dataset.ext;
      link.click();
      setTimeout(() => URL.revokeObjectURL(link.href), 1000);
    } else if (button.dataset.act === "select") {
      getSelection().selectAllChildren(el);
    } else {
      try {
        await navigator.clipboard.writeText(el.textContent);
      } catch { // a site without HTTPS has no clipboard object
        getSelection().selectAllChildren(el);
        if (!document.execCommand("copy")) return flash(button, "Нажмите Ctrl+C");
      }
      flash(button, "Скопировано");
    }
  });
})();
