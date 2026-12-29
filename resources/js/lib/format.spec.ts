import { describe, expect, it } from 'vitest';
import { completionPercent, displayCount } from './format';

describe('dashboard formatting', () => {
  it('shows missing counts as a dash and formats numeric counts in French', () => {
    expect(displayCount(null)).toBe('-');
    expect(displayCount(1250)).toBe('1 250');
  });

  it('clamps quota percentages and handles unlimited plans', () => {
    expect(completionPercent(4, 8)).toBe(50);
    expect(completionPercent(11, 8)).toBe(100);
    expect(completionPercent(2, null)).toBeNull();
  });
});
