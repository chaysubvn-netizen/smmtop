const fs = require("fs");
const path = require("path");
const { parse: parseSfc } = require("@vue/compiler-sfc");
const { baseParse, NodeTypes } = require("@vue/compiler-dom");
const babel = require("@babel/parser");

const root = path.resolve(__dirname, "..", "resources", "js");
const results = new Set();
const vietnamese = /[À-ỹĐđ]/u;

function add(value) {
    if (typeof value !== "string") return;
    const text = value.replace(/\s+/gu, " ").trim();
    if (text.length >= 2 && text.length <= 300 && vietnamese.test(text)) {
        results.add(text);
    }
}

function walkJs(node) {
    if (!node || typeof node !== "object") return;
    if (node.type === "StringLiteral") add(node.value);
    if (node.type === "TemplateElement") add(node.value?.cooked || node.value?.raw);

    for (const [key, value] of Object.entries(node)) {
        if (["loc", "start", "end", "extra"].includes(key)) continue;
        if (Array.isArray(value)) value.forEach(walkJs);
        else if (value && typeof value === "object") walkJs(value);
    }
}

function parseExpression(expression) {
    if (!expression) return;
    try {
        walkJs(babel.parseExpression(expression, { plugins: ["typescript"] }));
    } catch {
    }
}

function walkTemplate(node) {
    if (!node || typeof node !== "object") return;
    if (node.type === NodeTypes.TEXT) add(node.content);
    if (node.type === NodeTypes.INTERPOLATION) parseExpression(node.content?.content);
    if (node.type === NodeTypes.ATTRIBUTE) add(node.value?.content);
    if (node.type === NodeTypes.DIRECTIVE) parseExpression(node.exp?.content);
    if (Array.isArray(node.children)) node.children.forEach(walkTemplate);
    if (Array.isArray(node.props)) node.props.forEach(walkTemplate);
    if (node.branches) node.branches.forEach(walkTemplate);
}

function filesIn(directory) {
    return fs.readdirSync(directory, { withFileTypes: true }).flatMap((entry) => {
        const fullPath = path.join(directory, entry.name);
        return entry.isDirectory() ? filesIn(fullPath) : [fullPath];
    });
}

for (const file of filesIn(root)) {
    if (!file.endsWith(".vue") && !file.endsWith(".js")) continue;
    const source = fs.readFileSync(file, "utf8");

    if (file.endsWith(".vue")) {
        const { descriptor } = parseSfc(source, { filename: file });
        if (descriptor.template?.content) {
            walkTemplate(baseParse(descriptor.template.content));
        }
        for (const script of [descriptor.script, descriptor.scriptSetup]) {
            if (!script?.content) continue;
            walkJs(babel.parse(script.content, {
                sourceType: "module",
                plugins: script.lang === "ts" ? ["typescript"] : [],
            }));
        }
    } else {
        walkJs(babel.parse(source, { sourceType: "module" }));
    }
}

process.stdout.write(JSON.stringify([...results].sort()));
