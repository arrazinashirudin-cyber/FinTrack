const MAX_EXPRESSION_LENGTH = 256;
const MAX_AMOUNT_CENTS = 999999999999999n;

function gcd(left, right) {
    let a = left < 0n ? -left : left;
    let b = right < 0n ? -right : right;

    while (b !== 0n) {
        [a, b] = [b, a % b];
    }

    return a || 1n;
}

function fraction(numerator, denominator = 1n) {
    if (denominator === 0n) {
        throw new Error('divide_by_zero');
    }

    const sign = denominator < 0n ? -1n : 1n;
    const divisor = gcd(numerator, denominator);

    return {
        numerator: (numerator / divisor) * sign,
        denominator: (denominator / divisor) * sign,
    };
}

function parseNumber(value) {
    const [whole = '0', decimal = ''] = value.split('.');
    const cents = BigInt(`${whole || '0'}${decimal.padEnd(2, '0')}`);

    return fraction(cents, 100n);
}

function tokenize(expression) {
    if (expression.length === 0 || expression.length > MAX_EXPRESSION_LENGTH) {
        throw new Error('invalid');
    }

    const tokens = [];
    let offset = 0;

    while (offset < expression.length) {
        const remaining = expression.slice(offset);
        const match = remaining.match(/^\s*(\d+(?:\.\d{0,2})?|\.\d{1,2}|[+\-*/])/);

        if (!match) {
            throw new Error('invalid');
        }

        tokens.push(match[1]);
        offset += match[0].length;
    }

    if (tokens.length > 128) {
        throw new Error('invalid');
    }

    return tokens;
}

function applyOperator(operator, left, right) {
    switch (operator) {
        case '+':
            return fraction(
                left.numerator * right.denominator + right.numerator * left.denominator,
                left.denominator * right.denominator,
            );
        case '-':
            return fraction(
                left.numerator * right.denominator - right.numerator * left.denominator,
                left.denominator * right.denominator,
            );
        case '*':
            return fraction(left.numerator * right.numerator, left.denominator * right.denominator);
        case '/':
            if (right.numerator === 0n) {
                throw new Error('divide_by_zero');
            }

            return fraction(left.numerator * right.denominator, left.denominator * right.numerator);
        default:
            throw new Error('invalid');
    }
}

function parseExpression(tokens) {
    let position = 0;

    const parsePrimary = () => {
        const token = tokens[position];

        if (!token || !/^\d|^\./.test(token)) {
            throw new Error('invalid');
        }

        position += 1;

        return parseNumber(token);
    };

    const parseMultiplication = () => {
        let value = parsePrimary();

        while (tokens[position] === '*' || tokens[position] === '/') {
            const operator = tokens[position];
            position += 1;
            value = applyOperator(operator, value, parsePrimary());
        }

        return value;
    };

    const parseAddition = () => {
        let value = parseMultiplication();

        while (tokens[position] === '+' || tokens[position] === '-') {
            const operator = tokens[position];
            position += 1;
            value = applyOperator(operator, value, parseMultiplication());
        }

        return value;
    };

    const value = parseAddition();

    if (position !== tokens.length) {
        throw new Error('invalid');
    }

    return value;
}

function roundToCents(value) {
    const scaledNumerator = value.numerator * 100n;
    const quotient = scaledNumerator / value.denominator;
    const remainder = scaledNumerator % value.denominator;

    if (remainder === 0n) {
        return quotient;
    }

    const adjustment = (remainder < 0n ? -remainder : remainder) * 2n >= value.denominator ? (scaledNumerator < 0n ? -1n : 1n) : 0n;

    return quotient + adjustment;
}

export function calculateExpression(expression) {
    try {
        const value = parseExpression(tokenize(expression));
        const cents = roundToCents(value);

        return {
            cents,
            error: null,
            usable: cents > 0n && cents <= MAX_AMOUNT_CENTS,
        };
    } catch (error) {
        return {
            cents: null,
            error: error.message === 'divide_by_zero' ? 'divide_by_zero' : 'invalid',
            usable: false,
        };
    }
}

export function writeResultToAmountInput(amountInput, cents) {
    const whole = cents / 100n;
    const remainder = cents % 100n;
    const decimal = remainder === 0n ? '' : `,${String(remainder).padStart(2, '0')}`;

    amountInput.value = `${formatWholeNumber(whole)}${decimal}`;
    amountInput.dispatchEvent(new Event('input', { bubbles: true }));
    amountInput.dispatchEvent(new Event('change', { bubbles: true }));
}

function formatWholeNumber(whole) {
    return new Intl.NumberFormat('id-ID', { maximumFractionDigits: 0 }).format(whole);
}

function formatCents(cents) {
    const absolute = cents < 0n ? -cents : cents;
    const whole = absolute / 100n;
    const remainder = absolute % 100n;
    const decimal = remainder === 0n ? '' : `,${String(remainder).padStart(2, '0')}`;

    return `${cents < 0n ? '-' : ''}${formatWholeNumber(whole)}${decimal}`;
}

export function formatAmountForDisplay(value) {
    if (value === null || value === undefined || value === '') {
        return '';
    }

    const [wholePart, decimalPart = ''] = String(value ?? '').split('.');
    const wholeDigits = wholePart.replace(/\D/g, '') || '0';
    const decimalDigits = decimalPart.replace(/\D/g, '').slice(0, 2);
    const decimal = decimalDigits && !/^0+$/.test(decimalDigits) ? `,${decimalDigits}` : '';

    return `${formatWholeNumber(BigInt(wholeDigits))}${decimal}`;
}

export function normalizeDisplayedAmount(value) {
    const [wholePart, decimalPart] = String(value ?? '').split(',');
    const whole = wholePart.replace(/\D/g, '');
    const decimal = decimalPart?.replace(/\D/g, '').slice(0, 2);

    return decimal ? `${whole}.${decimal}` : whole;
}

export function formatAmountWhileTyping(value) {
    const sanitized = String(value ?? '').replace(/[^\d,]/g, '');
    const commaIndex = sanitized.indexOf(',');
    const whole = (commaIndex === -1 ? sanitized : sanitized.slice(0, commaIndex)).replace(/\D/g, '');
    const decimal = commaIndex === -1
        ? null
        : sanitized.slice(commaIndex + 1).replace(/\D/g, '').slice(0, 2);

    if (!whole && decimal === null) {
        return '';
    }

    const formattedWhole = whole ? formatWholeNumber(BigInt(whole)) : '0';

    return decimal === null ? formattedWhole : `${formattedWhole},${decimal}`;
}

export function formatCalculatorExpression(expression) {
    return expression.replace(/(\d+(?:\.\d*)?|\.\d+)/g, (number) => {
        const [wholePart, decimalPart] = number.split('.');
        const whole = wholePart || '0';
        const decimal = decimalPart === undefined || /^0*$/.test(decimalPart) ? '' : `,${decimalPart}`;

        return `${formatWholeNumber(BigInt(whole))}${decimal}`;
    });
}

export function initializeTransactionCalculators() {
    document.querySelectorAll('#transaction-calculator').forEach((calculator) => {
        if (calculator.dataset.initialized) {
            return;
        }

        calculator.dataset.initialized = 'true';

        const form = calculator.closest('form');
        const amountInput = form?.querySelector('#amount');
        const toggleButton = form?.querySelector('#calculator-toggle');
        const closeButton = calculator.querySelector('#calculator-close');
        const expressionOutput = calculator.querySelector('#calculator-expression');
        const resultOutput = calculator.querySelector('#calculator-result');
        const errorOutput = calculator.querySelector('#calculator-error');
        const useResultButton = calculator.querySelector('#calculator-use-result');
        let expression = '';
        let usableCents = null;

        if (!amountInput || !toggleButton || !closeButton || !expressionOutput || !resultOutput || !errorOutput || !useResultButton) {
            return;
        }

        const update = () => {
            expressionOutput.textContent = formatCalculatorExpression(expression);
            const calculation = expression ? calculateExpression(expression) : null;
            usableCents = calculation?.usable ? calculation.cents : null;
            resultOutput.textContent = calculation?.cents === null || !calculation
                ? '0'
                : formatCents(calculation.cents);
            useResultButton.disabled = usableCents === null;

            if (!calculation) {
                errorOutput.textContent = '';
            } else if (calculation.error === 'divide_by_zero') {
                errorOutput.textContent = calculator.dataset.errorZero;
            } else if (calculation.error) {
                errorOutput.textContent = calculator.dataset.errorInvalid;
            } else if (!calculation.usable) {
                errorOutput.textContent = calculation.cents > MAX_AMOUNT_CENTS
                    ? calculator.dataset.errorRange
                    : calculator.dataset.errorResult;
            } else {
                errorOutput.textContent = '';
            }
        };

        const close = () => {
            calculator.classList.add('hidden');
            toggleButton.setAttribute('aria-expanded', 'false');
            toggleButton.focus();
        };

        const append = (key) => {
            if (/^\d$/.test(key)) {
                const currentNumber = expression.split(/[+\-*/]/).at(-1) ?? '';
                const decimalPart = currentNumber.split('.')[1];

                if (decimalPart?.length >= 2 || expression.length >= MAX_EXPRESSION_LENGTH) {
                    return;
                }

                expression += key;
            } else if (key === '.') {
                const currentNumber = expression.split(/[+\-*/]/).at(-1) ?? '';

                if (!currentNumber.includes('.') && expression.length < MAX_EXPRESSION_LENGTH) {
                    expression += currentNumber ? '.' : '0.';
                }
            } else if (['+', '-', '*', '/'].includes(key)) {
                if (!expression || /[+\-*/]$/.test(expression)) {
                    return;
                }

                expression += key;
            }

            update();
        };

        toggleButton.addEventListener('click', () => {
            calculator.classList.toggle('hidden');
            const isOpen = !calculator.classList.contains('hidden');
            toggleButton.setAttribute('aria-expanded', String(isOpen));

            if (isOpen) {
                calculator.querySelector('[data-calculator-key="7"]')?.focus();
            }
        });

        closeButton.addEventListener('click', close);

        calculator.querySelectorAll('[data-calculator-key]').forEach((button) => {
            button.addEventListener('click', () => {
                const key = button.dataset.calculatorKey;

                if (key === 'clear') {
                    expression = '';
                    update();
                } else if (key === 'delete') {
                    expression = expression.slice(0, -1);
                    update();
                } else {
                    append(key);
                }
            });
        });

        useResultButton.addEventListener('click', () => {
            if (usableCents === null) {
                return;
            }

            writeResultToAmountInput(amountInput, usableCents);
            close();
        });

        calculator.addEventListener('keydown', (event) => {
            if (event.key === 'Escape') {
                event.preventDefault();
                close();
            } else if (event.key === 'Enter') {
                event.preventDefault();

                if (usableCents !== null) {
                    useResultButton.click();
                }
            } else if (event.key === 'Backspace') {
                event.preventDefault();
                expression = expression.slice(0, -1);
                update();
            } else if (/^\d$/.test(event.key) || ['.', '+', '-', '*', '/'].includes(event.key)) {
                event.preventDefault();
                append(event.key);
            }
        });

        update();
    });

    document.querySelectorAll('[data-amount-input]').forEach((amountInput) => {
        if (amountInput.dataset.initialized) {
            return;
        }

        amountInput.dataset.initialized = 'true';
        const form = amountInput.closest('form');
        amountInput.value = formatAmountForDisplay(amountInput.value);

        amountInput.addEventListener('input', () => {
            const originalValue = amountInput.value;
            const cursor = amountInput.selectionStart ?? originalValue.length;
            const decimalSeparator = originalValue.indexOf(',');
            const decimalDigitsBeforeCursor = decimalSeparator !== -1 && cursor > decimalSeparator
                ? originalValue.slice(decimalSeparator + 1, cursor).replace(/\D/g, '').length
                : null;
            const digitsBeforeCursor = originalValue.slice(0, cursor).replace(/\D/g, '').length;
            const formatted = formatAmountWhileTyping(originalValue);

            amountInput.value = formatted;

            let nextCursor = 0;

            if (decimalDigitsBeforeCursor !== null) {
                const formattedDecimalSeparator = formatted.indexOf(',');
                nextCursor = formattedDecimalSeparator + 1 + decimalDigitsBeforeCursor;
            } else {
                let digitsSeen = 0;

                while (nextCursor < formatted.length && digitsSeen < digitsBeforeCursor) {
                    if (/\d/.test(formatted[nextCursor])) {
                        digitsSeen += 1;
                    }

                    nextCursor += 1;
                }
            }

            amountInput.setSelectionRange(nextCursor, nextCursor);
        });

        form?.addEventListener('submit', () => {
            amountInput.value = normalizeDisplayedAmount(amountInput.value);
        });
    });
}
