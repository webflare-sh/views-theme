export function richTextExcerpt(html: string, limit?: number): string {
    const template = document.createElement('template');
    template.innerHTML = html;
    template.content.querySelectorAll('script, style').forEach(node => node.remove());
    template.content.querySelectorAll('br, p, li, div, h1, h2, h3, h4, h5, h6').forEach(node => node.after(' '));
    const text = template.content.textContent?.trim() ?? '';
    return limit !== undefined && text.length > limit ? text.slice(0, limit) + '…' : text;
}
