import type { CustomerProfileOperation, CustomerProfileOperations } from '@/types';
import { Link } from '@inertiajs/react';
import { useState } from 'react';

type TabTarget = 'visitas' | 'lealtad';

interface CustomerOperationsPanelProps {
    operations: CustomerProfileOperations;
    onOpenTab: (tab: TabTarget) => void;
}

export default function CustomerOperationsPanel({
    operations,
    onOpenTab,
}: CustomerOperationsPanelProps) {
    const [pending, setPending] = useState<string | null>(null);
    const groups = Array.from(new Set(operations.actions.map((action) => action.group)));

    const openTab = (action: CustomerProfileOperation) => {
        if (action.tab === null) return;

        setPending(action.key);
        onOpenTab(action.tab);
        setPending(null);
    };

    const renderAction = (action: CustomerProfileOperation) => {
        const base =
            'flex h-full flex-col items-start gap-1 rounded-xl border p-4 text-left transition';

        if (action.kind === 'tab' && action.enabled && action.tab !== null) {
            return (
                <button
                    key={action.key}
                    type="button"
                    className={`${base} btn-secondary justify-start`}
                    onClick={() => openTab(action)}
                >
                    <span className="text-sm font-semibold">{action.label}</span>
                    <span className="text-xs font-normal opacity-80">{action.description}</span>
                </button>
            );
        }

        if (action.kind === 'link' && action.enabled && action.href !== null) {
            return (
                <Link
                    key={action.key}
                    href={action.href}
                    className={`${base} btn-secondary justify-start`}
                    preserveScroll
                    preserveState
                    onStart={() => setPending(action.key)}
                    onFinish={() => setPending(null)}
                    onError={() => setPending(null)}
                >
                    <span className="text-sm font-semibold">{action.label}</span>
                    <span className="text-xs font-normal opacity-80">{action.description}</span>
                </Link>
            );
        }

        return (
            <div
                key={action.key}
                aria-disabled="true"
                className={`${base} border-dashed border-gray-300 bg-gray-50 text-gray-400 dark:border-gray-700 dark:bg-white/5 dark:text-gray-500`}
            >
                <span className="text-sm font-semibold">{action.label}</span>
                <span className="text-xs font-normal">{action.description}</span>
                <span className="text-xs font-normal">{action.reason}</span>
            </div>
        );
    };

    return (
        <section className="tail-card overflow-hidden" aria-busy={pending !== null}>
            <div className="card-header flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h2 className="text-base font-medium text-gray-800 dark:text-white/90">
                        Continuidad operativa
                    </h2>
                    <p className="mt-1 text-xs text-gray-500 dark:text-gray-400">
                        Accesos derivados del cliente {operations.customer_public_id}
                        {operations.branch_filter === null
                            ? ''
                            : ` y de la sucursal ${operations.branch_filter}`}
                        .
                    </p>
                </div>
                <span
                    aria-live="polite"
                    className="text-xs text-gray-500 dark:text-gray-400"
                    role="status"
                >
                    {pending === null ? '' : 'Abriendo acción…'}
                </span>
            </div>
            <div className="card-body space-y-5 p-5 sm:p-6">
                {groups.map((group) => (
                    <div key={group}>
                        <h3 className="mb-2 text-xs font-semibold tracking-[0.08em] text-gray-500 uppercase dark:text-gray-400">
                            {group}
                        </h3>
                        <div className="grid gap-3 sm:grid-cols-2 xl:grid-cols-3">
                            {operations.actions
                                .filter((action) => action.group === group)
                                .map(renderAction)}
                        </div>
                    </div>
                ))}
            </div>
        </section>
    );
}
