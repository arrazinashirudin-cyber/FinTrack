import test from 'node:test';
import assert from 'node:assert/strict';
import {
    calculateExpression,
    formatAmountForDisplay,
    formatAmountWhileTyping,
    formatCalculatorExpression,
    normalizeDisplayedAmount,
    writeResultToAmountInput,
} from '../../resources/js/transaction-calculator.js';

test('calculates addition, subtraction, multiplication, and division with operator precedence', () => {
    assert.equal(calculateExpression('150000+75000-25000').cents, 20000000n);
    assert.equal(calculateExpression('12*3+4').cents, 4000n);
    assert.equal(calculateExpression('9/3').cents, 300n);
});

test('keeps decimal currency precision and rounds the final result to cents', () => {
    assert.equal(calculateExpression('1.25+2.50').cents, 375n);
    assert.equal(calculateExpression('1/8').cents, 13n);
});

test('rejects division by zero and malformed expressions', () => {
    assert.equal(calculateExpression('10/0').error, 'divide_by_zero');
    assert.equal(calculateExpression('5+').error, 'invalid');
    assert.equal(calculateExpression('2**3').error, 'invalid');
    assert.equal(calculateExpression('1.234').error, 'invalid');
});

test('marks zero, negative, and over-limit results as unusable', () => {
    assert.equal(calculateExpression('0').usable, false);
    assert.equal(calculateExpression('1-2').usable, false);
    assert.equal(calculateExpression('10000000000000').usable, false);
    assert.equal(calculateExpression('9999999999999.99').usable, true);
});

test('writes the selected result to the amount input without submitting the form', () => {
    const events = [];
    const amountInput = {
        value: '',
        dispatchEvent: (event) => events.push(event.type),
    };

    writeResultToAmountInput(amountInput, calculateExpression('150000+75000-25000').cents);

    assert.equal(amountInput.value, '200.000');
    assert.deepEqual(events, ['input', 'change']);
});

test('formats Rupiah amounts for display while keeping the submitted value numeric', () => {
    assert.equal(formatAmountForDisplay('150000.00'), '150.000');
    assert.equal(formatAmountForDisplay('1500000.00'), '1.500.000');
    assert.equal(formatAmountForDisplay('12345.67'), '12.345,67');
    assert.equal(formatAmountWhileTyping('25000000'), '25.000.000');
    assert.equal(normalizeDisplayedAmount('12.345,67'), '12345.67');
    assert.equal(formatCalculatorExpression('150000+75000-25000'), '150.000+75.000-25.000');
    assert.equal(formatCalculatorExpression('150000.00'), '150.000');
});
