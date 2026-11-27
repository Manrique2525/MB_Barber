import type { CustomerLoyaltyPayload } from '@/types';
import LoyaltyHistory from '@/components/customer/LoyaltyHistory';
import LoyaltyOverview from '@/components/customer/LoyaltyOverview';

interface CustomerLoyaltyProps {
    loyalty: CustomerLoyaltyPayload;
}

export default function CustomerLoyalty({ loyalty }: CustomerLoyaltyProps) {
    return (
        <div className="space-y-5">
            <LoyaltyOverview loyalty={loyalty} />
            <LoyaltyHistory loyalty={loyalty} />
        </div>
    );
}
