<script>
  import { renderMarkdown } from '../../lib/markdown-lite.js';
  import ToolCallChip from './ToolCallChip.svelte';

  let { message } = $props();
  const html = $derived(message.role === 'assistant' ? renderMarkdown(message.text) : '');
</script>

<div class="msg msg--{message.role}">
  {#if message.role === 'user'}
    <div class="bubble bubble--user">{message.text}</div>
  {:else}
    {#if message.text}<div class="bubble bubble--assistant md">{@html html}</div>{/if}
    {#if message.tools?.length}
      <div class="tools">
        {#each message.tools as tool (tool.id)}<ToolCallChip {tool} />{/each}
      </div>
    {/if}
  {/if}
</div>

<style>
  .msg { display: flex; flex-direction: column; margin: 8px 0; }
  .msg--user { align-items: flex-end; }
  .bubble { max-width: 88%; padding: 8px 12px; border-radius: var(--radius-xl); font-size: 14px; line-height: 1.45; overflow-wrap: anywhere; }
  .bubble--user { background: var(--accent); color: var(--text-on-accent); border-bottom-right-radius: 4px; white-space: pre-wrap; }
  .bubble--assistant { background: var(--surface-chip); color: var(--text); border-bottom-left-radius: 4px; }
  .tools { margin-top: 4px; max-width: 94%; }
  .md :global(p) { margin: 0 0 4px; }
  .md :global(ul), .md :global(ol) { margin: 4px 0; padding-left: 20px; }
  .md :global(code) { font-family: var(--font-mono, monospace); font-size: 12px; background: var(--surface-muted); padding: 1px 4px; border-radius: 4px; }
  .md :global(a) { color: var(--accent); }
</style>
