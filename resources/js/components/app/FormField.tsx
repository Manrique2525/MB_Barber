import { cloneElement, isValidElement, useId } from 'react';
import type { ReactElement, ReactNode } from 'react';

interface FormFieldProps {
    label: string;
    children: ReactNode;
    error?: string;
    hint?: string;
    required?: boolean;
}

interface ControlProps {
    id?: string;
    required?: boolean;
    'aria-invalid'?: boolean;
    'aria-describedby'?: string;
}

export default function FormField({
    label,
    children,
    error,
    hint,
    required = false,
}: FormFieldProps) {
    const generatedId = useId();
    const hintId = `${generatedId}-hint`;
    const errorId = `${generatedId}-error`;
    const describedBy =
        [hint && !error ? hintId : null, error ? errorId : null].filter(Boolean).join(' ') ||
        undefined;
    const childProps = isValidElement(children) ? (children.props as ControlProps) : undefined;
    const controlId = childProps?.id ?? generatedId;
    const control = isValidElement(children)
        ? cloneElement(children as ReactElement<ControlProps>, {
              ...childProps,
              id: controlId,
              required: childProps?.required ?? required,
              'aria-invalid': error ? true : childProps?.['aria-invalid'],
              'aria-describedby':
                  [describedBy, childProps?.['aria-describedby']].filter(Boolean).join(' ') ||
                  undefined,
          })
        : children;

    return (
        <div className="block min-w-0">
            <label htmlFor={controlId} className="label mb-1">
                {label}
                {required && (
                    <>
                        <span aria-hidden="true"> *</span>
                        <span className="sr-only"> (obligatorio)</span>
                    </>
                )}
            </label>
            {control}
            {hint && !error && (
                <span id={hintId} className="hint-text block text-[0.75rem]">
                    {hint}
                </span>
            )}
            {error && (
                <span id={errorId} className="error-text block text-[0.75rem]" role="alert">
                    {error}
                </span>
            )}
        </div>
    );
}
