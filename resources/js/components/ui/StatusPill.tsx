import StatusBadge from '@/components/app/StatusBadge';
import type { CheckState } from '@/types';

interface StatusPillProps {
    state: CheckState;
}

export default function StatusPill({ state }: StatusPillProps) {
    return (
        <span className="inline-flex items-center align-middle">
            <StatusBadge tone={state === 'ok' ? 'success' : 'warning'}>
                <span className="inline-flex items-center gap-1.5">
                    <span
                        aria-hidden="true"
                        className={`size-1.5 rounded-full ${
                            state === 'ok' ? 'bg-green-600' : 'bg-orange-600'
                        }`}
                    />
                    {state === 'ok' ? 'Verificado' : 'Pendiente'}
                </span>
            </StatusBadge>
        </span>
    );
}
