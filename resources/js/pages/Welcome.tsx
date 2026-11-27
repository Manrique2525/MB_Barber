import StatusBadge from '@/components/app/StatusBadge';
import PublicLayout from '@/layouts/PublicLayout';
import { Head, Link } from '@inertiajs/react';

const problems = [
    {
        title: 'Citas desorganizadas',
        description:
            'La agenda, las confirmaciones y los cambios se pierden entre llamadas, mensajes y notas sueltas.',
    },
    {
        title: 'Información dispersa',
        description:
            'Clientes, servicios, barberos y sucursales quedan en herramientas distintas o en control manual.',
    },
    {
        title: 'Poca visibilidad del negocio',
        description:
            'Sin un panel claro es difícil entender qué está pasando, qué requiere atención y dónde mejorar.',
    },
    {
        title: 'Seguimiento inconsistente',
        description:
            'La experiencia del cliente y la operación diaria dependen demasiado de la memoria y no de un proceso.',
    },
];

const features = [
    {
        eyebrow: 'Disponible',
        title: 'Dashboard administrativo',
        description:
            'Resumen operativo con estados reales, accesos rápidos y visibilidad del espacio de trabajo.',
    },
    {
        eyebrow: 'Disponible',
        title: 'Administración de barberos',
        description:
            'Gestiona perfiles, estado activo, información de contacto y organización del equipo.',
    },
    {
        eyebrow: 'Disponible',
        title: 'Gestión de clientes',
        description:
            'Centraliza datos de clientes para dar seguimiento con orden y mantener contexto por barbería.',
    },
    {
        eyebrow: 'Disponible',
        title: 'Servicios y precios',
        description:
            'Define catálogo de servicios, duración y precios base con consistencia operativa.',
    },
    {
        eyebrow: 'Disponible',
        title: 'Sucursales',
        description:
            'Organiza la operación por sedes y mantén la estructura del negocio preparada para crecer.',
    },
    {
        eyebrow: 'Disponible',
        title: 'Permisos y auditoría',
        description:
            'Controla accesos por rol y consulta actividad relevante para mayor trazabilidad y confianza.',
    },
];

const steps = [
    {
        number: '01',
        title: 'Configura tu barbería',
        description: 'Define tu espacio, sucursales, servicios y reglas básicas de operación.',
    },
    {
        number: '02',
        title: 'Registra tu equipo y clientes',
        description:
            'Centraliza barberos, perfiles de clientes e información clave en un solo lugar.',
    },
    {
        number: '03',
        title: 'Organiza la operación',
        description: 'Usa permisos, módulos y flujos administrativos para trabajar con orden.',
    },
    {
        number: '04',
        title: 'Administra con visibilidad',
        description: 'Consulta el dashboard y la auditoría para tomar decisiones con más control.',
    },
];

const segments = [
    {
        title: 'Barberías independientes',
        description:
            'Profesionaliza la operación diaria, evita la improvisación y ofrece una experiencia más confiable.',
    },
    {
        title: 'Equipos con varios barberos',
        description:
            'Coordina personas, servicios y accesos con roles claros y información centralizada.',
    },
    {
        title: 'Negocios con varias sucursales',
        description:
            'Mantén una base organizada por espacios/sedes y prepara el negocio para escalar con control.',
    },
];

const faqs = [
    {
        q: '¿Qué es MB Barber?',
        a: 'MB Barber es una plataforma SaaS para administrar la operación de barberías: equipo, clientes, servicios, sucursales, permisos y visibilidad administrativa.',
    },
    {
        q: '¿Puedo administrar varios barberos?',
        a: 'Sí. El sistema incluye gestión de barberos con perfiles e información operativa dentro del espacio de la barbería.',
    },
    {
        q: '¿Puedo controlar varias sucursales?',
        a: 'Sí. MB Barber contempla la gestión de sucursales como parte de la estructura operativa del negocio.',
    },
    {
        q: '¿Puedo administrar clientes y servicios?',
        a: 'Sí. Puedes gestionar clientes y definir servicios con precios y duración desde los módulos disponibles.',
    },
    {
        q: '¿Necesito instalar un programa?',
        a: 'No. MB Barber es una aplicación web; se accede desde el navegador con las credenciales correspondientes.',
    },
    {
        q: '¿Cómo puedo comenzar?',
        a: 'Si ya tienes credenciales, inicia sesión. Si tu barbería aún no tiene acceso, el administrador o equipo responsable debe habilitar el espacio.',
    },
];

function SectionTitle({
    eyebrow,
    title,
    description,
    align = 'left',
}: {
    eyebrow: string;
    title: string;
    description: string;
    align?: 'left' | 'center';
}) {
    return (
        <div className={align === 'center' ? 'mx-auto max-w-3xl text-center' : 'max-w-3xl'}>
            <p className="text-xs leading-5 font-medium tracking-[0.04em] text-brand-600 uppercase dark:text-brand-400">
                {eyebrow}
            </p>
            <h2 className="mt-2 text-lg leading-7 font-semibold text-gray-800 dark:text-white/90">
                {title}
            </h2>
            <p
                className={`mt-2 text-sm leading-6 text-gray-500 dark:text-gray-400 ${
                    align === 'center' ? 'mx-auto' : ''
                }`}
            >
                {description}
            </p>
        </div>
    );
}

export default function Welcome() {
    return (
        <PublicLayout>
            <Head title="Plataforma para administrar barberías" />
            <div id="inicio" className="scroll-mt-20" />

            <section className="site-container py-8 sm:py-10">
                <div className="tail-card overflow-hidden">
                    <div className="card-header border-b border-gray-200 dark:border-gray-800">
                        <p className="text-xs leading-5 font-medium tracking-[0.04em] text-brand-600 uppercase dark:text-brand-400">
                            SaaS para barberías
                        </p>
                        <h1 className="mt-2 max-w-3xl text-heading-six leading-tight font-semibold text-gray-800 dark:text-white/90">
                            Tu barbería merece una{' '}
                            <span className="text-brand-600 dark:text-brand-400">mejor forma</span>{' '}
                            de trabajar.
                        </h1>
                    </div>
                    <div className="card-body p-5 sm:p-6">
                        <p className="max-w-2xl text-sm leading-6 text-gray-500 dark:text-gray-400">
                            Administra citas, clientes, barberos, servicios y operaciones desde una
                            sola plataforma. Dedica menos tiempo a organizar tu negocio y más tiempo
                            a hacerlo crecer.
                        </p>
                        <div className="mt-5 flex flex-wrap gap-2">
                            <a href="#funcionalidades" className="btn-primary">
                                Conocer la plataforma
                            </a>
                            <Link href="/login" className="btn-secondary">
                                Iniciar sesión
                            </Link>
                        </div>
                        <div className="mt-6 grid grid-cols-12 gap-4 md:gap-6">
                            {[
                                ['Enfoque', 'Control operativo real'],
                                ['Diseñado para', 'Barberías en crecimiento'],
                                ['Experiencia', 'Web, clara y profesional'],
                            ].map(([label, value]) => (
                                <div
                                    key={label}
                                    className="col-span-12 rounded-xl border border-gray-200 bg-gray-50 p-4 sm:col-span-6 lg:col-span-4 dark:border-gray-800 dark:bg-white/5"
                                >
                                    <p className="text-sm text-gray-500 dark:text-gray-400">
                                        {label}
                                    </p>
                                    <p className="mt-1.5 text-sm font-medium text-gray-800 dark:text-white/90">
                                        {value}
                                    </p>
                                </div>
                            ))}
                        </div>
                    </div>
                </div>
            </section>

            <section className="site-container py-8 sm:py-10">
                <div className="grid grid-cols-12 gap-4 md:gap-6">
                    <article className="tail-card col-span-12 overflow-hidden lg:col-span-4">
                        <div className="card-header border-b border-gray-200 dark:border-gray-800">
                            <h2 className="text-base font-medium text-gray-800 dark:text-white/90">
                                El problema real
                            </h2>
                        </div>
                        <div className="card-body p-5 sm:p-6">
                            <p className="text-sm leading-6 text-gray-500 dark:text-gray-400">
                                Cuando la operación depende de mensajes, hojas sueltas o memoria, el
                                negocio pierde tiempo, control y oportunidades. MB Barber propone
                                una base digital clara para trabajar con orden.
                            </p>
                            <div className="mt-4 rounded-xl border border-brand-200 bg-brand-50/50 p-4 dark:border-brand-800 dark:bg-brand-500/10">
                                <p className="text-sm font-medium text-gray-800 dark:text-white/90">
                                    El objetivo no es solo digitalizar tareas.
                                </p>
                                <p className="mt-1.5 text-sm leading-6 text-gray-500 dark:text-gray-400">
                                    Es dar al propietario y al equipo una forma profesional de
                                    operar, atender mejor y crecer con estructura.
                                </p>
                            </div>
                        </div>
                    </article>

                    <div className="col-span-12 grid gap-4 sm:grid-cols-2 md:gap-6 lg:col-span-8">
                        {problems.map((item, index) => (
                            <article key={item.title} className="tail-card overflow-hidden">
                                <div className="card-header border-b border-gray-200 dark:border-gray-800">
                                    <p className="text-xs font-medium tracking-[0.12em] text-brand-600 uppercase dark:text-brand-400">
                                        0{index + 1}
                                    </p>
                                </div>
                                <div className="card-body p-5 sm:p-6">
                                    <h3 className="text-base font-medium text-gray-800 dark:text-white/90">
                                        {item.title}
                                    </h3>
                                    <p className="mt-2 text-sm leading-6 text-gray-500 dark:text-gray-400">
                                        {item.description}
                                    </p>
                                </div>
                            </article>
                        ))}
                    </div>
                </div>
            </section>

            <section
                id="funcionalidades"
                className="scroll-mt-20 border-y border-gray-200 bg-white py-8 sm:py-10 dark:border-gray-800 dark:bg-white/3"
            >
                <div className="site-container">
                    <div className="tail-card overflow-hidden">
                        <div className="card-header border-b border-gray-200 dark:border-gray-800">
                            <SectionTitle
                                eyebrow="Funcionalidades"
                                title="Todo lo esencial para operar con control."
                                description="MB Barber reúne los módulos clave que una barbería necesita para gestionar su operación diaria con una experiencia moderna y clara."
                                align="center"
                            />
                        </div>
                        <div className="card-body p-5 sm:p-6">
                            <div className="grid grid-cols-12 gap-4 md:gap-6">
                                {features.map((feature) => (
                                    <article
                                        key={feature.title}
                                        className="tail-card col-span-12 overflow-hidden sm:col-span-6 xl:col-span-4"
                                    >
                                        <div className="card-header border-b border-gray-200 dark:border-gray-800">
                                            <StatusBadge tone="success">
                                                {feature.eyebrow}
                                            </StatusBadge>
                                        </div>
                                        <div className="card-body p-5 sm:p-6">
                                            <h3 className="text-base font-medium text-gray-800 dark:text-white/90">
                                                {feature.title}
                                            </h3>
                                            <p className="mt-2 text-sm leading-6 text-gray-500 dark:text-gray-400">
                                                {feature.description}
                                            </p>
                                        </div>
                                    </article>
                                ))}
                            </div>
                            <p className="mt-4 text-sm text-gray-500 dark:text-gray-400">
                                Se muestran capacidades disponibles o base implementada en el
                                proyecto. Funcionalidades futuras se comunicarán como “próximamente”
                                cuando aplique.
                            </p>
                        </div>
                    </div>
                </div>
            </section>

            <section className="site-container py-8 sm:py-10">
                <div className="tail-card overflow-hidden">
                    <div className="card-header border-b border-gray-200 dark:border-gray-800">
                        <SectionTitle
                            eyebrow="Cómo funciona"
                            title="Un recorrido simple para empezar a operar mejor."
                            description="La plataforma está pensada para que la configuración y la administración diaria sean claras, sin procesos innecesarios."
                        />
                    </div>
                    <div className="card-body p-5 sm:p-6">
                        <div className="grid grid-cols-12 gap-4 md:gap-6">
                            {steps.map((step) => (
                                <article
                                    key={step.number}
                                    className="tail-card col-span-12 overflow-hidden sm:col-span-6 lg:col-span-3"
                                >
                                    <div className="card-header border-b border-gray-200 dark:border-gray-800">
                                        <p className="text-sm font-medium text-brand-600 dark:text-brand-400">
                                            {step.number}
                                        </p>
                                    </div>
                                    <div className="card-body p-5 sm:p-6">
                                        <h3 className="text-base font-medium text-gray-800 dark:text-white/90">
                                            {step.title}
                                        </h3>
                                        <p className="mt-2 text-sm leading-6 text-gray-500 dark:text-gray-400">
                                            {step.description}
                                        </p>
                                    </div>
                                </article>
                            ))}
                        </div>
                    </div>
                </div>
            </section>

            <section
                id="beneficios"
                className="scroll-mt-20 border-y border-gray-200 bg-white py-8 sm:py-10 dark:border-gray-800 dark:bg-white/3"
            >
                <div className="site-container">
                    <div className="tail-card overflow-hidden">
                        <div className="card-header border-b border-gray-200 dark:border-gray-800">
                            <p className="text-xs leading-5 font-medium tracking-[0.04em] text-brand-600 uppercase dark:text-brand-400">
                                Beneficios por tipo de negocio
                            </p>
                            <h2 className="mt-2 text-lg leading-7 font-semibold text-gray-800 dark:text-white/90">
                                Una plataforma que se adapta al ritmo de tu barbería.
                            </h2>
                            <p className="mt-2 max-w-3xl text-sm leading-6 text-gray-500 dark:text-gray-400">
                                Desde un negocio independiente hasta una operación con varias sedes,
                                MB Barber aporta estructura, visibilidad y control para administrar
                                con mayor confianza.
                            </p>
                        </div>
                        <div className="card-body p-5 sm:p-6">
                            <div className="grid grid-cols-12 gap-4 md:gap-6">
                                {segments.map((segment) => (
                                    <article
                                        key={segment.title}
                                        className="tail-card col-span-12 overflow-hidden lg:col-span-4"
                                    >
                                        <div className="card-header border-b border-gray-200 dark:border-gray-800">
                                            <h3 className="text-base font-medium text-gray-800 dark:text-white/90">
                                                {segment.title}
                                            </h3>
                                        </div>
                                        <div className="card-body p-5 sm:p-6">
                                            <p className="text-sm leading-6 text-gray-500 dark:text-gray-400">
                                                {segment.description}
                                            </p>
                                        </div>
                                    </article>
                                ))}
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <section id="planes" className="site-container scroll-mt-20 py-8 sm:py-10">
                <div className="tail-card overflow-hidden">
                    <div className="card-header border-b border-gray-200 dark:border-gray-800">
                        <p className="text-xs leading-5 font-medium tracking-[0.04em] text-brand-600 uppercase dark:text-brand-400">
                            Planes
                        </p>
                        <h2 className="mt-2 text-lg leading-7 font-semibold text-gray-800 dark:text-white/90">
                            Planes comerciales disponibles próximamente.
                        </h2>
                        <p className="mt-2 max-w-3xl text-sm leading-6 text-gray-500 dark:text-gray-400">
                            Estamos definiendo los planes y condiciones comerciales de MB Barber.
                            Para conocer disponibilidad, alcance y opciones de implementación,
                            contacta al equipo responsable o inicia sesión si ya cuentas con acceso.
                        </p>
                    </div>
                    <div className="card-body p-5 sm:p-6">
                        <p className="text-sm text-gray-500 dark:text-gray-400">
                            No se muestran precios, descuentos ni límites comerciales hasta contar
                            con información oficial aprobada.
                        </p>
                    </div>
                    <div className="card-footer flex flex-wrap gap-2 border-t border-gray-200 dark:border-gray-800">
                        <Link href="/login" className="btn-primary">
                            Iniciar sesión
                        </Link>
                        <a href="#faq" className="btn-secondary">
                            Ver preguntas frecuentes
                        </a>
                    </div>
                </div>
            </section>

            <section
                id="faq"
                className="scroll-mt-20 border-y border-gray-200 bg-white py-8 sm:py-10 dark:border-gray-800 dark:bg-white/3"
            >
                <div className="site-container">
                    <div className="tail-card overflow-hidden">
                        <div className="card-header border-b border-gray-200 dark:border-gray-800">
                            <SectionTitle
                                eyebrow="Preguntas frecuentes"
                                title="Respuestas claras antes de comenzar."
                                description="Información basada en las capacidades actuales del producto y en su forma de acceso."
                                align="center"
                            />
                        </div>
                        <div className="card-body p-5 sm:p-6">
                            <div className="space-y-2">
                                {faqs.map((faq) => (
                                    <details
                                        key={faq.q}
                                        className="group tail-card overflow-hidden"
                                    >
                                        <summary className="card-header flex cursor-pointer list-none items-center justify-between gap-4 border-b border-gray-200 marker:hidden dark:border-gray-800">
                                            <span className="text-sm font-medium text-gray-800 dark:text-white/90">
                                                {faq.q}
                                            </span>
                                            <span
                                                aria-hidden="true"
                                                className="text-brand-600 transition group-open:rotate-45 dark:text-brand-400"
                                            >
                                                +
                                            </span>
                                        </summary>
                                        <div className="card-body p-5 sm:p-6">
                                            <p className="text-sm leading-6 text-gray-500 dark:text-gray-400">
                                                {faq.a}
                                            </p>
                                        </div>
                                    </details>
                                ))}
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <section className="site-container py-8 sm:py-10">
                <div className="tail-card overflow-hidden">
                    <div className="card-header border-b border-gray-200 dark:border-gray-800">
                        <p className="text-xs leading-5 font-medium tracking-[0.04em] text-brand-600 uppercase dark:text-brand-400">
                            Comienza hoy
                        </p>
                        <h2 className="mt-2 text-lg leading-7 font-semibold text-gray-800 dark:text-white/90">
                            Es momento de llevar tu barbería al siguiente nivel.
                        </h2>
                    </div>
                    <div className="card-body p-5 sm:p-6">
                        <p className="max-w-2xl text-sm leading-6 text-gray-500 dark:text-gray-400">
                            Organiza tu operación, centraliza la información clave y trabaja con una
                            plataforma diseñada para la realidad de las barberías modernas.
                        </p>
                    </div>
                    <div className="card-footer flex flex-wrap gap-2 border-t border-gray-200 dark:border-gray-800">
                        <Link href="/login" className="btn-primary">
                            Iniciar sesión
                        </Link>
                        <a href="#funcionalidades" className="btn-secondary">
                            Conocer funcionalidades
                        </a>
                    </div>
                </div>
            </section>
        </PublicLayout>
    );
}
