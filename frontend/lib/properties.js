// Shared helpers for Notion-style custom properties: the type catalog,
// status-category labels, and formatting a stored value as display text.
// Used by both the editable PropertyValue field and the read-only chips
// on Card.svelte, so the two never disagree on what a value "means".
import { t } from './i18n.js';

export const PROPERTY_TYPES = [
  { value: 'text', label: t('js.props.type_text') },
  { value: 'number', label: t('js.props.type_number') },
  { value: 'boolean', label: t('js.props.type_boolean') },
  { value: 'date', label: t('js.props.type_date') },
  { value: 'select', label: t('js.props.type_select') },
  { value: 'multi_select', label: t('js.props.type_multi_select') },
  { value: 'status', label: t('js.props.type_status') },
  { value: 'assignee', label: t('js.props.type_assignee') },
];

export const STATUS_CATEGORIES = [
  { value: 'todo', label: t('js.props.cat_todo') },
  { value: 'in_progress', label: t('js.props.cat_in_progress') },
  { value: 'done', label: t('js.props.cat_done') },
];

export function typeLabel(type) {
  return PROPERTY_TYPES.find((t) => t.value === type)?.label ?? type;
}

export function hasOptions(type) {
  return type === 'select' || type === 'multi_select' || type === 'status';
}

export function emptyValueFor(type) {
  return type === 'multi_select' ? [] : null;
}

/** Human-readable text for a property value, or '' when there's nothing to show. */
export function formatPropertyValue(property, value, members = []) {
  switch (property.type) {
    case 'text':
      return value || '';
    case 'number':
      return value === null || value === undefined ? '' : String(value);
    case 'boolean':
      return value === true ? t('js.props.yes') : value === false ? t('js.props.no') : '';
    case 'date':
      return value ? String(value).slice(0, 10) : '';
    case 'select':
    case 'status': {
      const opt = property.options.find((o) => o.id === value);
      return opt ? opt.label : '';
    }
    case 'multi_select': {
      const ids = value || [];
      return property.options.filter((o) => ids.includes(o.id)).map((o) => o.label).join(', ');
    }
    case 'assignee': {
      const m = members.find((mm) => mm.id === value);
      return m ? m.name : '';
    }
    default:
      return '';
  }
}
