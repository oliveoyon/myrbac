import { readFileSync } from 'node:fs';
import { pathToFileURL } from 'node:url';
import { resolve } from 'node:path';

const { Workbook, SpreadsheetFile } = await import(pathToFileURL(resolve(process.argv[2])).href);
const request = readFileSync('app/Http/Requests/StoreCaseSummaryRequest.php', 'utf8');
const rules = new Map([...request.matchAll(/^\s{12}'([\w.*]+)' => (.*)$/gm)].map(m => [m[1], m[2]]));
rules.set('court_id', "['required', 'integer']");
const book = Workbook.create();
function sheet(name, keys) {
    const s = book.worksheets.add(name);
    const column = i => i < 26 ? String.fromCharCode(65 + i) : column(Math.floor(i / 26) - 1) + column(i % 26);
    const header = s.getRange(`A1:${column(keys.length - 1)}1`);
    header.values = [keys];
    header.format.fill = '#254D46';
    header.format.font.color = '#FFFFFF';
    header.format.font.bold = true;
    header.format.columnWidth = 25;
    s.freezePanes.freezeRows(1);
    return s;
}
const follow = ['follow_up_date', 'follow_up_action', 'intervention_to_be_taken_date', 'interventions_to_be_taken'];
const cases = [...rules.keys()].filter(k => !k.includes('.') && !['complainant', 'defendant', 'summary_attachments', ...follow].includes(k));
const people = [...rules.keys()].filter(k => k.startsWith('complainant.*.')).map(k => k.split('.').at(-1));
const caseSheet = sheet('Cases', ['source_key', ...cases]);
const partySheet = sheet('Parties', ['source_key', 'side', ...people]);
const followSheet = sheet('Follow-ups', ['source_key', ...follow]);
const form = readFileSync('resources/views/dashboard/admin/case-summary-demo.blade.php', 'utf8');
function options(field) {
    const select = [...form.matchAll(/<select\b([^>]*)>([\s\S]*?)<\/select>/g)]
        .find(m => m[1].includes('name="' + field + '"'));
    return [...(select?.[2] ?? '').matchAll(/<option\b[^>]*\bvalue="([^"{}]+)"/g)].map(m => m[1]);
}
function dropdown(s, i, values) {
    if (values.length) s.getRangeByIndexes(1, i, 3000, 1).dataValidation = { rule: { type: 'list', values: [...new Set(values)] } };
}
const fixed = {
    summary_type: ['Paralegal Intervention', 'Judicial Intervention'],
    case_nature: ['Civil Case', 'Criminal Case'],
    sex: ['Male', 'Female', 'Transgender Person'],
    disability: ['Yes', 'No'],
    representation: ['Self', 'Lawyer', 'Prosecution', 'NGO', 'Legal Aid Office', 'Other'],
};
if (process.argv.includes('--dropdowns')) {
    cases.forEach((k, i) => dropdown(caseSheet, i + 1,
        rules.get(k) === '$yesNo,' ? ['Yes', 'No'] : fixed[k] ?? options(k)));
    dropdown(partySheet, 1, ['complainant', 'defendant']);
    people.forEach((k, i) => dropdown(partySheet, i + 2, fixed[k] ?? []));
}
const guide = sheet('Field Guide', ['sheet', 'field', 'entry_rule']);
const rows = [
    ['All', 'source_key', 'Your unique reference for a case in this workbook. Repeat it on child rows. Not a Central ID.'],
    ['Parties', 'side', 'complainant or defendant. Paralegal cases require at least one of each.'],
    ['Cases', 'case sections', 'Provide compoundable sections, a non-compoundable section, or both.'],
    ['Cases', 'disposal', 'Only one disposal outcome may be Yes.'],
    ['All', 'dates', 'Use YYYY-MM-DD. Filing date <= last hearing <= next hearing.'],
    ['All', 'upload', 'Preparation template only. Case Summary does not yet have a bulk uploader.'],
    ['All', 'identifiers', 'Use configured district, PNGO, court and Act IDs. Do not copy legacy IDs into these columns.'],
    ['All', 'attachments', 'Not included. Keep evidence files separately.'],
];
function describe(k) {
    const rule = rules.get(k);
    const choices = [...(rule.match(/Rule::in\(\[(.*?)\]/)?.[1] ?? '').matchAll(/'([^']+)'/g)].map(m => m[1]);
    return [rule.includes("'required'") ? 'Required' : /required_(if|with)/.test(rule) ? 'Conditionally required' : 'Optional',
        rule === '$yesNo,' ? 'Yes / No' : choices.join(' / '),
        rule.includes("'array'") ? 'Separate multiple values with |' : '',
        rule.includes("'integer'") ? 'Whole number' : ''].filter(Boolean).join('. ');
}
for (const k of cases) rows.push(['Cases', k, describe(k)]);
for (const k of people) rows.push(['Parties', k, describe('complainant.*.' + k)]);
for (const k of follow) rows.push(['Follow-ups', k, describe(k)]);
guide.getRange(`A2:C${rows.length + 1}`).values = rows;
guide.getRange('C:C').format.columnWidth = 90;
const sample = process.argv.includes('--sample');
if (sample) {
    const data = JSON.parse(readFileSync(0, 'utf8'));
    const cell = value => Array.isArray(value) ? value.join('|') : typeof value === 'boolean' ? (value ? 'Yes' : 'No') : typeof value === 'string' && /^\d{4}-\d{2}-\d{2}T/.test(value) ? value.slice(0, 10) : (value ?? null);
    const write = (s, values) => {
        if (values.length) s.getRangeByIndexes(1, 0, values.length, values[0].length).values = values;
    };
    const key = i => 'SAMPLE-' + (i + 1);
    write(caseSheet, data.map((row, i) => [key(i), ...cases.map(k => cell(row[k]))]));
    write(partySheet, data.flatMap((row, i) => row.parties.map(p => [key(i), p.side, ...people.map(k => cell(p[k]))])));
    write(followSheet, data.flatMap((row, i) => row.followUps.map(f => [key(i), ...follow.map(k => cell(f[k]))])));
    console.log(data.map(row => [row.summary_type, row.parties.length, row.followUps.length]));
}
const result = await SpreadsheetFile.exportXlsx(book);
await result.save(process.argv.includes('--dropdowns') && !sample ? 'docs/case-summary-template-dropdowns.xlsx'
    : process.argv.includes('--dropdowns') && process.argv.includes('--real') ? 'storage/app/private/case-summary-real-samples-dropdowns.xlsx'
    : process.argv.includes('--real') ? 'storage/app/private/case-summary-real-samples.xlsx'
    : sample ? 'docs/case-summary-import-samples.xlsx' : 'docs/case-summary-import-template.xlsx');
