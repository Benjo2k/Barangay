const fs = require('fs');
const path = require('path');
const { marked } = require('marked');

const markdownPath = path.join(__dirname, '..', 'Barangay_System_User_Manual.md');
const outputPath = path.join(__dirname, '..', 'manual.html');

const markdown = fs.readFileSync(markdownPath, 'utf-8');
const htmlContent = marked.parse(markdown, {
  mangle: false,
  headerIds: true,
});

const template = `<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8" />
<title>Barangay Management Information System - User Manual</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Libre+Franklin:wght@300;400;600;700&family=Playfair+Display:wght@600&display=swap" rel="stylesheet">
<style>
  @page {
    size: Letter;
    margin: 1in;
  }
  body {
    font-family: 'Libre Franklin', Arial, sans-serif;
    color: #1f1f1f;
    background: #f4f4f2;
    margin: 0;
    padding: 0;
    counter-reset: page 201;
  }
  main {
    max-width: 7in;
    margin: 0 auto;
    background: #fff;
    padding: 1in 1.2in;
    box-shadow: 0 0 30px rgba(0,0,0,0.08);
  }
  h1, h2, h3 {
    font-family: 'Playfair Display', 'Times New Roman', serif;
    color: #c2185b;
    margin-top: 2.2rem;
    margin-bottom: 0.6rem;
  }
  h1 { font-size: 2.1rem; border-bottom: 3px solid #ffe0ec; padding-bottom: 0.5rem; }
  h2 { font-size: 1.5rem; border-left: 6px solid #ffcdd2; padding-left: 0.5rem; }
  h3 { font-size: 1.25rem; color: #333; }
  p { line-height: 1.6; margin: 0.4rem 0 1rem 0; }
  ul { margin: 0.5rem 0 1.5rem 1.2rem; line-height: 1.5; }
  li { margin-bottom: 0.4rem; }
  code { font-family: 'Fira Code', monospace; background: #f7f7f9; padding: 0.1rem 0.3rem; border-radius: 4px; }
  pre { background: #0a192f; color: #e0fbfc; padding: 0.9rem; border-radius: 10px; overflow-x: auto; }
  table { width: 100%; border-collapse: collapse; margin-bottom: 1.5rem; }
  th, td { border: 1px solid #f1d2df; padding: 0.6rem; }
  th { background: #fde6ef; text-transform: uppercase; letter-spacing: 0.05em; font-size: 0.8rem; }
  blockquote { border-left: 4px solid #ff80ab; padding-left: 1rem; color: #5d5d5d; font-style: italic; }
  .doc-header {
    text-transform: uppercase;
    letter-spacing: 0.2em;
    font-size: 0.78rem;
    margin-bottom: 2rem;
    color: #7a7a7a;
  }
  footer {
    text-align: center;
    font-size: 0.75rem;
    color: #A0A0A0;
    margin-top: 3rem;
  }
</style>
</head>
<body>
  <main>
    <div class="doc-header">Barangay MIS User Manual &mdash; Page 202 onward</div>
    ${htmlContent}
    <footer>Confidential - Barangay Use Only</footer>
  </main>
</body>
</html>`;

fs.writeFileSync(outputPath, template, 'utf-8');
console.log('HTML manual generated at', outputPath);
