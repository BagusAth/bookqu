import '../shared/alpine.js';
import { linkFieldErrors } from './field-errors.js';

// After Alpine has shown the form that was refused.
window.addEventListener('load', () => requestAnimationFrame(() => linkFieldErrors()));
