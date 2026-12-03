import {
    mdiAccountCircle,
    mdiMonitor,
    mdiBullhorn,
    mdiDomain,
    mdiShieldCrown,
    mdiViewList,
    mdiViewModule,
    mdiLockCheckOutline,
    mdiAccountSupervisor,
    mdiAccount,
    mdiBook,
    mdiShieldLock,
    mdiFileDocumentCheck,
    mdiReceiptText,
    mdiAccountCog,
    mdiAccountGroup,
    mdiLinkVariant,
    mdiMicrophone,
} from "@mdi/js";

const userHasAnyRole = (userRoles, targetRoles) => {
    return userRoles.some(role => targetRoles.includes(role));
};

export const getMenu = (userRoles = []) => {
    const isRevisor = userRoles.includes("Revisor");
    const isEditor = userRoles.includes("Editor");
    const isAdmin = userRoles.includes("Admin");
    const isPostulante = userRoles.includes("Postulante");
    const isSuperAdmin = userHasAnyRole(userRoles, ["SuperAdmin", "Super Admin"]);
    
    // 👇 NUEVO: Detectamos si es Finanzas 👇
    const isFinanzas = userRoles.includes("Finanzas");

    let articleMenuItem;

    if (isRevisor && isEditor) {
        articleMenuItem = {
            label: "Artículos",
            icon: mdiBook,
            permission: "article.index",
            menu: [
                { route: "article.diffuse", label: "Artículos para Distribuir", icon: mdiBullhorn, permission: "article.index" },
                { route: "article.qualify", label: "Artículos para Evaluar", icon: mdiFileDocumentCheck, permission: "article.index" },
            ],
        };
    } else if (isRevisor) {
        articleMenuItem = { route: "article.qualify", label: "Artículos para Evaluar", icon: mdiFileDocumentCheck, permission: "article.index" };
    } else if (isEditor) {
        articleMenuItem = { route: "article.diffuse", label: "Artículos para Distribuir", icon: mdiBullhorn, permission: "article.index" };
    } else {
        articleMenuItem = { route: "article.index", label: "Artículos", icon: mdiBook, permission: "article.index" };
    }

    const menu = [
        { route: "dashboard", icon: mdiMonitor, label: "Inicio", to: "/dashboard" },
        { route: "profile.edit", label: "Perfil", icon: mdiAccountCircle },
        
        // 👇 MIS PONENCIAS: Talleristas, Conferencistas y Admins 👇
        ...(userHasAnyRole(userRoles, ["Tallerista", "Conferencista", "Admin", "SuperAdmin", "Super Admin"]) ? [
            { route: "speakers.index", label: "Mis Ponencias", icon: mdiMicrophone }
        ] : []),

        // 👇 SEGURIDAD: Solo para SuperAdmin 👇
        ...(isSuperAdmin ? [{
            label: "Seguridad",
            icon: mdiShieldLock,
            permission: "menu.seguridad",
            menu: [
                { label: "Modulos", route: "module.index", icon: mdiViewModule, permission: "module.index" },
                { label: "Permisos", route: "permission.index", icon: mdiLockCheckOutline, permission: "permission.index" },
                { label: "Roles", route: "role.index", icon: mdiAccountSupervisor, permission: "role.index" },
                { label: "Usuarios", route: "user.index", icon: mdiAccount, permission: "user.index" },
                { label: "Administradores", route: "admin.assignments.index", icon: mdiAccountCog },
                { label: "Reconocimientos", route: "reconocimiento.index", icon: mdiShieldCrown, permission: "reconocimiento.index" },
            ],
        }] : []),
        
        // 👇 El divisor solo se muestra si hay algo arriba 👇
        ...((isAdmin || isSuperAdmin) ? [{ isDivider: true }] : []),
        
        // 👇 CATÁLOGOS: Solo para Admin y SuperAdmin 👇
        ...((isAdmin || isSuperAdmin) ? [{
            label: "Catálogos",
            icon: mdiViewList,
            permission: "menu.catalogo",
            menu: [
                { route: "call.index", label: "Convocatorias", icon: mdiBullhorn, permission: "call.index" },
                { label: "Tipos de Artículos", route: "articleType.index", icon: mdiViewModule, permission: "articleType.index" },
                { label: "Áreas Prioritarias", route: "knowledgeSubArea.index", icon: mdiViewModule },
                { label: "Programas de Estudio", route: "knowledgeArea.index", icon: mdiViewModule, permission: "knowledgeArea.index" },
                // INSTITUCIONES: SOLO SUPER ADMIN
                ...(isSuperAdmin ? [
                    { label: "Instituciones", route: "institution.index", icon: mdiDomain, permission: "institution.index" },
                ] : [])
            ],
        }] : []),

        // 👇 REGISTROS E INVITACIONES: Visible para Admin y Super Admin 👇
        ...((isAdmin || isSuperAdmin) ? [{
            label: "Registros",
            route: "records.index",
            icon: mdiAccountGroup,
        },
        {
            label: "Invitaciones",
            route: "invitation.index",
            icon: mdiLinkVariant,
        }] : []),

        // 👇 CORRECCIÓN: Ocultar Artículos si es Finanzas 👇
        ...(!isFinanzas ? [articleMenuItem] : []),

        // 👇 PAGOS: Restringido a SuperAdmin, Admin, Postulante y Finanzas 👇
        ...(userHasAnyRole(userRoles, ["Postulante", "Admin", "SuperAdmin", "Super Admin", "Finanzas"]) ? [
            { route: "paymentVoucher.index", label: "Pagos", icon: mdiReceiptText, permission: "paymentVoucher.index" }
        ] : []),
        
        // 👇 GRÁFICAS: Solo para SuperAdmin 👇
        ...(isSuperAdmin ? [{
            label: "Gráficas",
            icon: mdiViewList,
            permission: "menu.graficas",
            menu: [
                { route: "article.graphs.institution", label: "Artículos por institución", icon: mdiBullhorn },
                { label: "Artículos por tipo de artículo", route: "article.graphs.articleType", icon: mdiViewModule },
                { label: "Artículos por estatus", route: "article.graphs.status", icon: mdiViewModule },
                { label: "Artículos por fecha de postulación", route: "article.graphs.date", icon: mdiViewModule },
                { label: "Artículos por usuario", route: "article.graphs.user", icon: mdiDomain },
                { label: "Artículos por programa de estudio", route: "article.graphs.program", icon: mdiDomain },
                { label: "Artículos por área prioritaria", route: "article.graphs.area", icon: mdiDomain },
            ],
        }] : []),
        
        // GENERAR GAFETES (Visible para Admin y Super Admin)
        ...((isAdmin || isSuperAdmin) ? [
            { label: "Generar Gafetes", route: "generate.gafetes", icon: mdiBook }
        ] : []),
    ];

    if (userHasAnyRole(userRoles, ["Postulante", "Admin", "Admin-Revista", "SuperAdmin", "Super Admin"])) {
        menu.push({ label: "Diapositivas", route: "diapositivas.index", icon: mdiBook });
    }

    // 👇 CONSTANCIAS: Se mantiene visible para Postulante (Círculo verde) 👇
    if (userHasAnyRole(userRoles, ["Postulante", "Admin", "SuperAdmin", "Super Admin"])) {
        menu.push({ label: "Constancias", route: "constancia.name", icon: mdiShieldCrown });
    }

    const rolesForRecognition = [
        "Admin", "SuperAdmin", "Super Admin", "Editor", "Revisor", 
        "Tallerista", "Conferencista", "Admin-Revista", "Asistente", "Moderador", "Staff"
    ];
    if (userHasAnyRole(userRoles, rolesForRecognition)) {
        menu.push({ label: "Generar Reconocimiento de Participación", route: "constancia.generate", icon: mdiShieldCrown });
    }

    return menu;
};