(()=>{var Ae=Object.defineProperty;var a=(e,t,i)=>()=>{if(i)throw i[0];try{return e&&(t=e(e=0)),t}catch(s){throw i=[s],s}};var n=(e,t)=>{for(var i in t)Ae(e,i,{get:t[i],enumerable:!0})};var v,b=a(()=>{v=`{% block tinect_passkeys_widget_summary %}
<div class="tinect-passkeys-widget-summary">
    <sw-loader v-if="isLoading" />
    <p
        v-else-if="hasError"
        class="tinect-passkeys-widget-summary__empty"
    >
        {{ $t('tinect-passkeys.dashboard.loadError') }}
    </p>
    <dl
        v-else-if="summary"
        class="tinect-passkeys-widget-summary__tiles"
    >
        <div
            v-for="tile in tiles"
            :key="tile.key"
            class="tinect-passkeys-widget-summary__tile"
        >
            <dt class="tinect-passkeys-widget-summary__label">
                {{ tile.label }}
            </dt>
            <dd class="tinect-passkeys-widget-summary__value">
                {{ tile.value }}
            </dd>
            <dd
                v-if="tile.hint"
                class="tinect-passkeys-widget-summary__hint"
            >
                {{ tile.hint }}
            </dd>
        </div>
    </dl>
</div>
{% endblock %}
`});var k=a(()=>{});var _={};n(_,{default:()=>Pe});var Pe,x=a(()=>{b();k();Pe={template:v,inject:["acl","tinectPasskeyApiService"],props:{settings:{type:Object,required:!1,default:()=>({})}},data(){return{summary:null,isLoading:!0,hasError:!1}},computed:{salesChannelId(){return this.settings.salesChannelId??null},adoptionRate(){return this.summary?.customers?this.summary.customersWithPasskey/this.summary.customers:0},tiles(){return this.summary?[{key:"customersWithPasskey",value:this.formatNumber(this.summary.customersWithPasskey),label:this.$t("tinect-passkeys.dashboard.summary.customersWithPasskey"),hint:this.$t("tinect-passkeys.dashboard.summary.adoptionRate",{rate:this.formatPercent(this.adoptionRate),customers:this.formatNumber(this.summary.customers)})},{key:"passkeys",value:this.formatNumber(this.summary.passkeys),label:this.$t("tinect-passkeys.dashboard.summary.passkeys")},{key:"activeCustomers",value:this.formatNumber(this.summary.activeCustomers),label:this.$t("tinect-passkeys.dashboard.summary.activeCustomers",{days:this.summary.activeDays})},{key:"passwordLoginDisabled",value:this.formatNumber(this.summary.passwordLoginDisabled),label:this.$t("tinect-passkeys.dashboard.summary.passwordLoginDisabled")}]:[]}},watch:{salesChannelId:{immediate:!0,handler(){this.load()}}},methods:{async load(){if(!this.acl.can("customer.viewer")){this.isLoading=!1;return}this.isLoading=!0,this.hasError=!1;try{this.summary=await this.tinectPasskeyApiService.getDashboardSummary({salesChannelId:this.salesChannelId})}catch{this.summary=null,this.hasError=!0}finally{this.isLoading=!1}},formatNumber(e){return new Intl.NumberFormat().format(e)},formatPercent(e){return new Intl.NumberFormat(void 0,{style:"percent",maximumFractionDigits:1}).format(e)}}}});var D,C=a(()=>{D=`{% block tinect_passkeys_widget_added %}
<div class="tinect-passkeys-widget-added">
    <div class="tinect-passkeys-widget-added__total">
        {{ formattedTotal }}
    </div>
    <sw-chart-card
        class="tinect-passkeys-widget-added__chart"
        :available-ranges="availableRanges"
        :default-range-index="defaultRangeIndex"
        :series="chartSeries"
        :options="chartOptions"
        :is-loading="isLoading"
        type="bar"
        fill-empty-values="day"
        sort
        position-identifier="tinect-passkeys-widget-added"
        @sw-chart-card-range-update="onRangeUpdate"
    >
        <template #range-option="{ range }">
            {{ $t(\`tinect-passkeys.dashboard.range.\${range}\`) }}
        </template>
    </sw-chart-card>
</div>
{% endblock %}
`});var L=a(()=>{});var A={};n(A,{default:()=>Fe});var c,ze,Fe,S=a(()=>{C();L();c={"7Days":7,"30Days":30,"90Days":90,"180Days":180,"360Days":360},ze="30Days",Fe={template:D,inject:["acl","tinectPasskeyApiService"],emits:["update-settings"],props:{settings:{type:Object,required:!1,default:()=>({})}},data(){return{series:[],selectedRange:Object.hasOwn(c,this.settings.range)?this.settings.range:ze,fromDate:null,isLoading:!0}},computed:{salesChannelId(){return this.settings.salesChannelId??null},availableRanges(){return Object.keys(c)},defaultRangeIndex(){return Math.max(0,this.availableRanges.indexOf(this.selectedRange))},total(){return this.series.reduce((e,t)=>e+t.y,0)},formattedTotal(){return new Intl.NumberFormat().format(this.total)},chartSeries(){return[{name:this.$t("tinect-passkeys.dashboard.added.seriesName"),data:this.series}]},chartOptions(){return{dataLabels:{enabled:!1},xaxis:{type:"datetime",min:this.fromDate?.getTime(),labels:{datetimeUTC:!1}},yaxis:{min:0,forceNiceScale:!0,labels:{formatter:e=>Math.round(e).toString()}}}}},watch:{salesChannelId:{immediate:!0,handler(){this.load()}}},methods:{async load(){if(!this.acl.can("customer.viewer")){this.isLoading=!1;return}let e=c[this.selectedRange],t=new Date;t.setHours(0,0,0,0),t.setDate(t.getDate()-e),this.isLoading=!0,this.fromDate=t;try{let i=await this.tinectPasskeyApiService.getDashboardAddedPerDay({days:e,salesChannelId:this.salesChannelId,timeZone:this.timeZone()});this.series=i.days.map(s=>({x:Date.parse(`${s.date}T00:00:00`),y:s.count}))}catch{this.series=[]}finally{this.isLoading=!1}},timeZone(){return Shopware.Store.get("session").currentUser?.timeZone??Intl.DateTimeFormat().resolvedOptions().timeZone},onRangeUpdate(e){Object.hasOwn(c,e)&&(this.selectedRange=e,this.$emit("update-settings",{range:e}),this.load())}}}});var E,$=a(()=>{E=`{% block tinect_passkeys_widget_recent %}
<div class="tinect-passkeys-widget-recent">
    <p
        v-if="hasError"
        class="tinect-passkeys-widget-recent__empty"
    >
        {{ $t('tinect-passkeys.dashboard.loadError') }}
    </p>
    <p
        v-else-if="!isLoading && passkeys.length === 0"
        class="tinect-passkeys-widget-recent__empty"
    >
        {{ $t('tinect-passkeys.dashboard.recent.empty') }}
    </p>
    <sw-data-grid
        v-else
        class="tinect-passkeys-widget-recent__grid"
        :data-source="passkeys"
        :columns="columns"
        :is-loading="isLoading"
        :show-selection="false"
        :show-actions="false"
        :plain-appearance="true"
        :allow-inline-edit="false"
        :allow-column-edit="false"
    >
        <template #column-customer="{ item }">
            <router-link :to="{ name: 'sw.customer.detail', params: { id: item.customerId } }">
                {{ item.lastName }}, {{ item.firstName }}
            </router-link>
            <div class="tinect-passkeys-widget-recent__customer-number">
                {{ item.customerNumber }}
            </div>
        </template>

        <template #column-createdAt="{ item }">
            {{ formatDate(item.createdAt) }}
        </template>

        <template #column-lastUsedAt="{ item }">
            {{ item.lastUsedAt ? formatDate(item.lastUsedAt) : $t('tinect-passkeys.customerCard.neverUsed') }}
        </template>
    </sw-data-grid>
</div>
{% endblock %}
`});var P=a(()=>{});var T={};n(T,{default:()=>Ne});var Ne,z=a(()=>{$();P();Ne={template:E,inject:["acl","tinectPasskeyApiService"],props:{settings:{type:Object,required:!1,default:()=>({})}},data(){return{passkeys:[],isLoading:!0,hasError:!1}},computed:{salesChannelId(){return this.settings.salesChannelId??null},limit(){return this.settings.limit??10},params(){return{salesChannelId:this.salesChannelId,limit:this.limit}},columns(){return[{property:"customer",label:this.$t("tinect-passkeys.dashboard.recent.columnCustomer"),primary:!0},{property:"name",label:this.$t("tinect-passkeys.customerCard.columnName")},{property:"createdAt",label:this.$t("tinect-passkeys.customerCard.columnCreatedAt")},{property:"lastUsedAt",label:this.$t("tinect-passkeys.customerCard.columnLastUsedAt")}]},dateFilter(){return Shopware.Filter.getByName("date")}},watch:{params:{immediate:!0,handler(){this.load()}}},methods:{async load(){if(!this.acl.can("customer.viewer")){this.isLoading=!1;return}this.isLoading=!0,this.hasError=!1;try{let e=await this.tinectPasskeyApiService.getDashboardRecent(this.params);this.passkeys=e.passkeys}catch{this.passkeys=[],this.hasError=!0}finally{this.isLoading=!1}},formatDate(e){return e?this.dateFilter(`${e.replace(" ","T")}Z`):"-"}}}});var Y,X=a(()=>{Y=`{% block tinect_2fa_widget_summary %}
<div class="tinect-2fa-widget-summary">
    <sw-loader v-if="isLoading" />
    <p
        v-else-if="hasError"
        class="tinect-2fa-widget-summary__empty"
    >
        {{ $t('tinect-login-2fa.dashboard.loadError') }}
    </p>
    <dl
        v-else-if="summary"
        class="tinect-2fa-widget-summary__tiles"
    >
        <div
            v-for="tile in tiles"
            :key="tile.key"
            class="tinect-2fa-widget-summary__tile"
            :class="\`tinect-2fa-widget-summary__tile--\${tile.key}\`"
        >
            <dt class="tinect-2fa-widget-summary__label">
                {{ tile.label }}
            </dt>
            <dd class="tinect-2fa-widget-summary__value">
                {{ tile.value }}
            </dd>
            <dd
                v-if="tile.hint"
                class="tinect-2fa-widget-summary__hint"
            >
                {{ tile.hint }}
            </dd>
        </div>
    </dl>
</div>
{% endblock %}
`});var ee=a(()=>{});var te={};n(te,{default:()=>mt});var mt,ie=a(()=>{X();ee();mt={template:Y,inject:["acl","tinectLogin2faService"],props:{settings:{type:Object,required:!1,default:()=>({})}},data(){return{summary:null,isLoading:!0,hasError:!1}},computed:{salesChannelId(){return this.settings.salesChannelId??null},protectedCustomers(){return this.summary?this.summary.totp+this.summary.email+this.summary.enforced:0},tiles(){return this.summary?[{key:"protected",value:this.formatNumber(this.protectedCustomers),label:this.$t("tinect-login-2fa.dashboard.summary.protected"),hint:this.$t("tinect-login-2fa.dashboard.summary.share",{rate:this.formatPercent(this.share(this.protectedCustomers,this.summary.customers)),total:this.formatNumber(this.summary.customers)})},{key:"totp",value:this.formatNumber(this.summary.totp),label:this.$t("tinect-login-2fa.dashboard.summary.totp")},{key:"email",value:this.formatNumber(this.summary.email),label:this.$t("tinect-login-2fa.dashboard.summary.email")},{key:"enforced",value:this.formatNumber(this.summary.enforced),label:this.$t("tinect-login-2fa.dashboard.summary.enforced"),hint:this.$t("tinect-login-2fa.dashboard.summary.enforcedHint")}]:[]}},watch:{salesChannelId:{immediate:!0,handler(){this.load()}}},methods:{async load(){if(!this.acl.can("customer.viewer")){this.isLoading=!1;return}this.isLoading=!0,this.hasError=!1;try{this.summary=await this.tinectLogin2faService.getDashboard("summary",{salesChannelId:this.salesChannelId})}catch{this.summary=null,this.hasError=!0}finally{this.isLoading=!1}},share(e,t){return t?e/t:0},formatNumber(e){return new Intl.NumberFormat().format(e)},formatPercent(e){return new Intl.NumberFormat(void 0,{style:"percent",maximumFractionDigits:1}).format(e)}}}});var se,ae=a(()=>{se=`{% block tinect_2fa_widget_activated %}
<div class="tinect-2fa-widget-activated">
    <div class="tinect-2fa-widget-activated__total">
        {{ formattedTotal }}
        <span class="tinect-2fa-widget-activated__breakdown">
            {{ formattedBreakdown }}
        </span>
    </div>
    <sw-chart-card
        class="tinect-2fa-widget-activated__chart"
        :available-ranges="availableRanges"
        :default-range-index="defaultRangeIndex"
        :series="chartSeries"
        :options="chartOptions"
        :is-loading="isLoading"
        type="bar"
        fill-empty-values="day"
        sort
        position-identifier="tinect-2fa-widget-activated"
        @sw-chart-card-range-update="onRangeUpdate"
    >
        <template #range-option="{ range }">
            {{ $t(\`tinect-login-2fa.dashboard.range.\${range}\`) }}
        </template>
    </sw-chart-card>
</div>
{% endblock %}
`});var ne=a(()=>{});var oe={};n(oe,{default:()=>ht});var m,pt,ht,re=a(()=>{ae();ne();m={"7Days":7,"30Days":30,"90Days":90,"180Days":180,"360Days":360},pt="30Days",ht={template:se,inject:["acl","tinectLogin2faService"],emits:["update-settings"],props:{settings:{type:Object,required:!1,default:()=>({})}},data(){return{days:[],selectedRange:Object.hasOwn(m,this.settings.range)?this.settings.range:pt,fromDate:null,isLoading:!0}},computed:{salesChannelId(){return this.settings.salesChannelId??null},availableRanges(){return Object.keys(m)},defaultRangeIndex(){return Math.max(0,this.availableRanges.indexOf(this.selectedRange))},totals(){return this.days.reduce((e,t)=>({totp:e.totp+t.totp,email:e.email+t.email}),{totp:0,email:0})},formattedTotal(){return new Intl.NumberFormat().format(this.totals.totp+this.totals.email)},formattedBreakdown(){let e=new Intl.NumberFormat;return this.$t("tinect-login-2fa.dashboard.activated.breakdown",{totp:e.format(this.totals.totp),email:e.format(this.totals.email)})},chartSeries(){return[{name:this.$t("tinect-login-2fa.dashboard.activated.seriesTotp"),data:this.points("totp")},{name:this.$t("tinect-login-2fa.dashboard.activated.seriesEmail"),data:this.points("email")}]},chartOptions(){return{chart:{stacked:!0},dataLabels:{enabled:!1},legend:{show:!0,position:"bottom"},xaxis:{type:"datetime",min:this.fromDate?.getTime(),labels:{datetimeUTC:!1}},yaxis:{min:0,forceNiceScale:!0,labels:{formatter:e=>Math.round(e).toString()}}}}},watch:{salesChannelId:{immediate:!0,handler(){this.load()}}},methods:{async load(){if(!this.acl.can("customer.viewer")){this.isLoading=!1;return}let e=m[this.selectedRange],t=new Date;t.setHours(0,0,0,0),t.setDate(t.getDate()-e),this.isLoading=!0,this.fromDate=t;try{let i=await this.tinectLogin2faService.getDashboard("activated-per-day",{days:e,salesChannelId:this.salesChannelId,timeZone:this.timeZone()});this.days=i.days}catch{this.days=[]}finally{this.isLoading=!1}},points(e){return this.days.map(t=>({x:Date.parse(`${t.date}T00:00:00`),y:t[e]}))},timeZone(){return Shopware.Store.get("session").currentUser?.timeZone??Intl.DateTimeFormat().resolvedOptions().timeZone},onRangeUpdate(e){Object.hasOwn(m,e)&&(this.selectedRange=e,this.$emit("update-settings",{range:e}),this.load())}}}});var ce,le=a(()=>{ce=`{% block tinect_2fa_widget_recent %}
<div class="tinect-2fa-widget-recent">
    <p
        v-if="hasError"
        class="tinect-2fa-widget-recent__empty"
    >
        {{ $t('tinect-login-2fa.dashboard.loadError') }}
    </p>
    <p
        v-else-if="!isLoading && activations.length === 0"
        class="tinect-2fa-widget-recent__empty"
    >
        {{ $t('tinect-login-2fa.dashboard.recent.empty') }}
    </p>
    <sw-data-grid
        v-else
        class="tinect-2fa-widget-recent__grid"
        :data-source="activations"
        :columns="columns"
        :is-loading="isLoading"
        :show-selection="false"
        :show-actions="false"
        :plain-appearance="true"
        :allow-inline-edit="false"
        :allow-column-edit="false"
    >
        <template #column-customer="{ item }">
            <router-link :to="{ name: 'sw.customer.detail', params: { id: item.customerId } }">
                {{ item.lastName }}, {{ item.firstName }}
            </router-link>
            <div class="tinect-2fa-widget-recent__customer-number">
                {{ item.customerNumber }}
            </div>
        </template>

        <template #column-method="{ item }">
            <span
                class="tinect-2fa-widget-recent__method"
                :class="\`tinect-2fa-widget-recent__method--\${item.method}\`"
            >
                {{ methodLabel(item.method) }}
            </span>
        </template>

        <template #column-createdAt="{ item }">
            {{ formatDate(item.createdAt) }}
        </template>
    </sw-data-grid>
</div>
{% endblock %}
`});var de=a(()=>{});var me={};n(me,{default:()=>ft});var ft,ue=a(()=>{le();de();ft={template:ce,inject:["acl","tinectLogin2faService"],props:{settings:{type:Object,required:!1,default:()=>({})}},data(){return{activations:[],isLoading:!0,hasError:!1}},computed:{salesChannelId(){return this.settings.salesChannelId??null},limit(){return this.settings.limit??10},params(){return{salesChannelId:this.salesChannelId,limit:this.limit}},columns(){return[{property:"customer",label:this.$t("tinect-login-2fa.dashboard.recent.columnCustomer"),primary:!0},{property:"method",label:this.$t("tinect-login-2fa.dashboard.recent.columnMethod")},{property:"createdAt",label:this.$t("tinect-login-2fa.dashboard.recent.columnCreatedAt")}]},dateFilter(){return Shopware.Filter.getByName("date")}},watch:{params:{immediate:!0,handler(){this.load()}}},methods:{async load(){if(!this.acl.can("customer.viewer")){this.isLoading=!1;return}this.isLoading=!0,this.hasError=!1;try{let e=await this.tinectLogin2faService.getDashboard("recent",this.params);this.activations=e.activations}catch{this.activations=[],this.hasError=!0}finally{this.isLoading=!1}},methodLabel(e){return this.$t(`tinect-login-2fa.dashboard.method.${e}`)},formatDate(e){return e?this.dateFilter(`${e.replace(" ","T")}Z`):"-"}}}});var ge,he=a(()=>{ge=`{% block sw_customer_base_metadata_active %}
    {% parent() %}

    <sw-description-list>
        {% block sw_customer_base_metadata_2fa_label %}
        <dt class="sw-customer-base-info__label">
            {{ $tc('tinect-login-2fa.customer.title') }}
        </dt>
        {% endblock %}

        {% block sw_customer_base_metadata_2fa_content %}
        <dd
            v-if="!customerEditMode || !twoFactorAuthenticationRemovable"
            class="sw-customer-base__label-is-active"
        >
            {{ twoFactorAuthenticationLabel }}
        </dd>
        {% endblock %}

        {% block sw_customer_base_metadata_2fa_editor %}
        <dd v-else>
            {{ twoFactorAuthenticationLabel }}
            <mt-button
                @click="disable2FA"
            >
                {{ $tc('tinect-login-2fa.customer.disable') }}
            </mt-button>
        </dd>
        {% endblock %}

        {% block sw_customer_base_metadata_2fa_trusted_devices_label %}
        <dt class="sw-customer-base-info__label">
            {{ $tc('tinect-login-2fa.customer.trusted-devices.title') }}
        </dt>
        {% endblock %}

        {% block sw_customer_base_metadata_2fa_trusted_devices_content %}
        <dd class="sw-customer-base__label-is-active">
            {{ $tc('tinect-login-2fa.customer.trusted-devices.count', trustedDeviceCount, { count: trustedDeviceCount }) }}
            <mt-button
                v-if="customerEditMode && trustedDeviceCount > 0"
                @click="revokeTrustedDevices"
            >
                {{ $tc('tinect-login-2fa.customer.trusted-devices.revoke') }}
            </mt-button>
        </dd>
        {% endblock %}
    </sw-description-list>
{% endblock %}
`});var fe={};n(fe,{default:()=>bt});var bt,we=a(()=>{he();bt={template:ge,inject:["tinectLogin2faService"],mixins:[Shopware.Mixin.getByName("notification")],data(){return{twoFactorAuthenticationMethod:null,twoFactorAuthenticationForced:!1,trustedDeviceCount:0}},computed:{twoFactorAuthenticationLabel(){return this.twoFactorAuthenticationMethod==="totp"?this.$tc("tinect-login-2fa.customer.method.totp"):this.twoFactorAuthenticationMethod==="email"?this.$tc(this.twoFactorAuthenticationForced?"tinect-login-2fa.customer.method.email-forced":"tinect-login-2fa.customer.method.email"):this.$tc("tinect-login-2fa.customer.method.none")},twoFactorAuthenticationRemovable(){return this.twoFactorAuthenticationMethod!==null&&!this.twoFactorAuthenticationForced}},methods:{createdComponent(){this.$super("createdComponent"),this.loadTwoFactorAuthenticationStatus()},loadTwoFactorAuthenticationStatus(){this.twoFactorAuthenticationMethod=null,this.twoFactorAuthenticationForced=!1,this.trustedDeviceCount=0,this.customer?.id&&this.tinectLogin2faService.getCustomerStatus(this.customer.id).then(e=>{this.twoFactorAuthenticationMethod=e.method??null,this.twoFactorAuthenticationForced=e.forced===!0,this.trustedDeviceCount=e.trustedDevices??0}).catch(()=>{})},disable2FA(){this.tinectLogin2faService.removeCustomerSecret(this.customer.id).then(()=>{this.loadTwoFactorAuthenticationStatus()})},revokeTrustedDevices(){this.tinectLogin2faService.removeCustomerTrustedDevices(this.customer.id).then(()=>{this.createNotificationSuccess({message:this.$tc("tinect-login-2fa.customer.trusted-devices.revoked")}),this.loadTwoFactorAuthenticationStatus()})}}}});var be,ye=a(()=>{be=`{% block tinect_passkey_customer_card %}
<mt-card
    class="tinect-passkey-customer-card"
    position-identifier="tinect-passkey-customer-card"
    :title="$t('tinect-passkeys.customerCard.title')"
    :is-loading="isLoading"
>
    <mt-banner
        v-if="passwordLoginDisabled"
        class="tinect-passkey-customer-card__password-login"
        variant="info"
        :closable="false"
    >
        {{ $t('tinect-passkeys.customerCard.passwordLoginDisabled') }}
        <mt-button
            v-if="acl.can('customer.editor')"
            class="tinect-passkey-customer-card__enable-password-login"
            size="small"
            variant="secondary"
            @click="showEnablePasswordLoginModal = true"
        >
            {{ $t('tinect-passkeys.customerCard.actionEnablePasswordLogin') }}
        </mt-button>
    </mt-banner>
    <template
        v-if="passkeys.length > 0"
        #grid
    >
        <sw-data-grid
            :data-source="passkeys"
            :columns="columns"
            :show-selection="false"
            :show-actions="acl.can('customer.editor')"
            :plain-appearance="true"
        >
            <template #column-createdAt="{ item }">
                {{ formatDate(item.createdAt) }}
            </template>

            <template #column-lastUsedAt="{ item }">
                {{ item.lastUsedAt ? formatDate(item.lastUsedAt) : $t('tinect-passkeys.customerCard.neverUsed') }}
            </template>

            <template #actions="{ item }">
                <sw-context-menu-item
                    variant="danger"
                    @click="passkeyToDelete = item"
                >
                    {{ $t('tinect-passkeys.customerCard.actionDelete') }}
                </sw-context-menu-item>
            </template>
        </sw-data-grid>
        <sw-modal
            v-if="passkeyToDelete"
            :title="$t('global.default.warning')"
            variant="small"
            @modal-close="passkeyToDelete = null"
        >
            <p>
                {{ $t('tinect-passkeys.customerCard.deleteConfirm', { name: passkeyToDelete.name }) }}
            </p>
            <template #modal-footer>
                <mt-button
                    size="small"
                    variant="secondary"
                    @click="passkeyToDelete = null"
                >
                    {{ $t('global.default.cancel') }}
                </mt-button>
                <mt-button
                    size="small"
                    variant="critical"
                    @click="deletePasskey(passkeyToDelete)"
                >
                    {{ $t('global.default.delete') }}
                </mt-button>
            </template>
        </sw-modal>
    </template>
    <!-- no v-else: the grid above is a slot, so it is no sibling for the compiler -->
    <p v-if="passkeys.length === 0 && !isLoading">
        {{ $t('tinect-passkeys.customerCard.empty') }}
    </p>
    <sw-modal
        v-if="showEnablePasswordLoginModal"
        :title="$t('global.default.warning')"
        variant="small"
        @modal-close="showEnablePasswordLoginModal = false"
    >
        <p>
            {{ $t('tinect-passkeys.customerCard.enablePasswordLoginConfirm') }}
        </p>
        <template #modal-footer>
            <mt-button
                size="small"
                variant="secondary"
                @click="showEnablePasswordLoginModal = false"
            >
                {{ $t('global.default.cancel') }}
            </mt-button>
            <mt-button
                size="small"
                variant="primary"
                @click="enablePasswordLogin"
            >
                {{ $t('tinect-passkeys.customerCard.actionEnablePasswordLogin') }}
            </mt-button>
        </template>
    </sw-modal>
</mt-card>
{% endblock %}`});var ve={};n(ve,{default:()=>kt});var kt,ke=a(()=>{ye();kt={template:be,inject:["acl","tinectPasskeyApiService"],mixins:[Shopware.Mixin.getByName("notification")],props:{customerId:{type:String,required:!0}},data(){return{passkeys:[],passwordLoginDisabled:!1,isLoading:!1,passkeyToDelete:null,showEnablePasswordLoginModal:!1}},computed:{columns(){return[{property:"name",label:this.$t("tinect-passkeys.customerCard.columnName"),primary:!0},{property:"createdAt",label:this.$t("tinect-passkeys.customerCard.columnCreatedAt")},{property:"lastUsedAt",label:this.$t("tinect-passkeys.customerCard.columnLastUsedAt")}]},dateFilter(){return Shopware.Filter.getByName("date")}},watch:{customerId:{immediate:!0,handler(){this.loadPasskeys()}}},methods:{async loadPasskeys(){if(this.acl.can("customer.viewer")){this.isLoading=!0;try{let e=await this.tinectPasskeyApiService.getCustomerPasskeys(this.customerId);this.passkeys=e.passkeys,this.passwordLoginDisabled=e.passwordLoginDisabled}finally{this.isLoading=!1}}},async enablePasswordLogin(){this.showEnablePasswordLoginModal=!1,this.isLoading=!0;try{await this.tinectPasskeyApiService.enableCustomerPasswordLogin(this.customerId),this.createNotificationSuccess({message:this.$t("tinect-passkeys.customerCard.notificationPasswordLoginEnabled")})}catch{this.createNotificationError({message:this.$t("tinect-passkeys.customerCard.notificationPasswordLoginError")})}finally{await this.loadPasskeys()}},async deletePasskey(e){this.isLoading=!0;try{await this.tinectPasskeyApiService.deleteCustomerPasskey(this.customerId,e.id),this.createNotificationSuccess({message:this.$t("tinect-passkeys.customerCard.notificationDeleteSuccess")})}catch{this.createNotificationError({message:this.$t("tinect-passkeys.customerCard.notificationDeleteError")})}finally{this.passkeyToDelete=null,await this.loadPasskeys()}},formatDate(e){return e?this.dateFilter(`${e.replace(" ","T")}Z`):"-"}}}});var xe,_e=a(()=>{xe=`{% block sw_customer_detail_base_default_addresses_card %}
{% parent() %}

<tinect-passkey-customer-card
    v-if="customer?.id && !customer.guest"
    :customer-id="customer.id"
/>
{% endblock %}`});var Ce={};n(Ce,{default:()=>xt});var xt,De=a(()=>{_e();xt={template:xe}});var w={"tinect-passkeys":{customerCard:{title:"Passkeys",columnName:"Bezeichnung",columnCreatedAt:"Erstellt",columnLastUsedAt:"Zuletzt verwendet",neverUsed:"Noch nie",empty:"Der Kunde hat keine Passkeys hinterlegt.",actionDelete:"Entfernen",deleteConfirm:"Passkey \u201E{name}\u201C wirklich entfernen? Der Kunde kann sich damit nicht mehr anmelden.",notificationDeleteSuccess:"Der Passkey wurde entfernt.",notificationDeleteError:"Der Passkey konnte nicht entfernt werden.",passwordLoginDisabled:"Der Kunde hat die Anmeldung per Passwort deaktiviert und meldet sich nur noch mit Passkey an.",actionEnablePasswordLogin:"Passwort-Login wieder aktivieren",notificationPasswordLoginEnabled:"Die Anmeldung per Passwort ist wieder aktiviert.",notificationPasswordLoginError:"Die Anmeldung per Passwort konnte nicht aktiviert werden.",enablePasswordLoginConfirm:"Die Anmeldung per Passwort f\xFCr diesen Kunden wieder aktivieren? Der Kunde wird per Mail dar\xFCber informiert."},dashboard:{group:"Passkeys",salesChannel:"Verkaufskanal",salesChannelHelp:"Nur Kunden dieses Verkaufskanals ber\xFCcksichtigen. Leer lassen f\xFCr alle Verkaufskan\xE4le.",loadError:"Die Daten konnten nicht geladen werden.",range:{"7Days":"Letzte 7 Tage","30Days":"Letzte 30 Tage","90Days":"Letzte 90 Tage","180Days":"Letzte 180 Tage","360Days":"Letzte 360 Tage"},summary:{label:"Passkey-Nutzung",description:"Kunden mit Passkeys, Anteil an allen Kunden und Anmeldung nur per Passkey",customersWithPasskey:"Kunden mit Passkey",adoptionRate:"{rate} von {customers} Kunden",passkeys:"Passkeys",activeCustomers:"In den letzten {days} Tagen verwendet",passwordLoginDisabled:"Passwort-Login deaktiviert"},added:{label:"Hinzugef\xFCgte Passkeys",description:"Anzahl der hinzugef\xFCgten Passkeys pro Tag",seriesName:"Hinzugef\xFCgte Passkeys"},recent:{label:"Zuletzt hinzugef\xFCgte Passkeys",description:"Die neuesten Passkeys mit ihren Kunden",limit:"Anzahl der Eintr\xE4ge",columnCustomer:"Kunde",empty:"Es wurden noch keine Passkeys hinzugef\xFCgt."}}}};var y={"tinect-passkeys":{customerCard:{title:"Passkeys",columnName:"Name",columnCreatedAt:"Created",columnLastUsedAt:"Last used",neverUsed:"Never",empty:"This customer has no passkeys.",actionDelete:"Remove",deleteConfirm:'Really remove passkey "{name}"? The customer can no longer log in with it.',notificationDeleteSuccess:"The passkey has been removed.",notificationDeleteError:"The passkey could not be removed.",passwordLoginDisabled:"The customer disabled the password login and only logs in with passkeys.",actionEnablePasswordLogin:"Enable password login again",notificationPasswordLoginEnabled:"The password login has been enabled again.",notificationPasswordLoginError:"The password login could not be enabled.",enablePasswordLoginConfirm:"Enable the password login for this customer again? The customer is informed by e-mail."},dashboard:{group:"Passkeys",salesChannel:"Sales channel",salesChannelHelp:"Only include customers of this sales channel. Leave empty for all sales channels.",loadError:"The data could not be loaded.",range:{"7Days":"Last 7 days","30Days":"Last 30 days","90Days":"Last 90 days","180Days":"Last 180 days","360Days":"Last 360 days"},summary:{label:"Passkey usage",description:"Customers with passkeys, share of all customers and passkey-only logins",customersWithPasskey:"Customers with passkey",adoptionRate:"{rate} of {customers} customers",passkeys:"Passkeys",activeCustomers:"Used in the last {days} days",passwordLoginDisabled:"Password login disabled"},added:{label:"Added passkeys",description:"Number of added passkeys per day",seriesName:"Added passkeys"},recent:{label:"Recently added passkeys",description:"The latest passkeys with their customers",limit:"Number of entries",columnCustomer:"Customer",empty:"No passkeys have been added yet."}}}};var{ApiService:o}=Shopware.Classes,r=class extends o{constructor(t,i,s="_action/tinect-passkeys"){super(t,i,s)}getCustomerPasskeys(t){return this.httpClient.get(`${this.getApiBasePath()}/customer/${t}`,{headers:this.getBasicHeaders()}).then(i=>o.handleResponse(i))}enableCustomerPasswordLogin(t){return this.httpClient.post(`${this.getApiBasePath()}/customer/${t}/enable-password-login`,{},{headers:this.getBasicHeaders()}).then(i=>o.handleResponse(i))}deleteCustomerPasskey(t,i){return this.httpClient.delete(`${this.getApiBasePath()}/customer/${t}/${i}`,{headers:this.getBasicHeaders()}).then(s=>o.handleResponse(s))}getDashboardSummary(t={}){return this.getDashboard("summary",t)}getDashboardRecent(t={}){return this.getDashboard("recent",t)}getDashboardAddedPerDay(t={}){return this.getDashboard("added-per-day",t)}getDashboard(t,i){return this.httpClient.get(`${this.getApiBasePath()}/dashboard/${t}`,{params:Object.fromEntries(Object.entries(i).filter(([,s])=>s!=null)),headers:this.getBasicHeaders()}).then(s=>o.handleResponse(s))}};var d="tinect-passkeys",p={name:"salesChannelId",type:"entity",entity:"sales_channel",label:"tinect-passkeys.dashboard.salesChannel",helpText:"tinect-passkeys.dashboard.salesChannelHelp",default:null},F=!1;function Oe(){let e=Shopware.FroshDashboard;F||!e||(F=!0,e.registerGroup({id:d,label:"tinect-passkeys.dashboard.group",position:40}),e.registerWidget({id:"tinect-passkeys-widget-summary",label:"tinect-passkeys.dashboard.summary.label",description:"tinect-passkeys.dashboard.summary.description",icon:"regular-key",component:"tinect-passkeys-widget-summary",defaultSize:"medium",supportedSizes:["small","medium","large","full"],group:d,acl:["customer.viewer"],settings:[p]}),e.registerWidget({id:"tinect-passkeys-widget-added",label:"tinect-passkeys.dashboard.added.label",description:"tinect-passkeys.dashboard.added.description",icon:"regular-chart-line",component:"tinect-passkeys-widget-added",defaultSize:"medium",supportedSizes:["medium","large","full"],group:d,acl:["customer.viewer"],settings:[p]}),e.registerWidget({id:"tinect-passkeys-widget-recent",label:"tinect-passkeys.dashboard.recent.label",description:"tinect-passkeys.dashboard.recent.description",icon:"regular-list",component:"tinect-passkeys-widget-recent",defaultSize:"large",supportedSizes:["medium","large","full"],group:d,acl:["customer.viewer"],settings:[p,{name:"limit",type:"select",label:"tinect-passkeys.dashboard.recent.limit",default:10,options:[{value:5,label:"5"},{value:10,label:"10"},{value:20,label:"20"},{value:50,label:"50"}]}]}))}Shopware.Component.register("tinect-passkeys-widget-summary",()=>Promise.resolve().then(()=>(x(),_)));Shopware.Component.register("tinect-passkeys-widget-added",()=>Promise.resolve().then(()=>(S(),A)));Shopware.Component.register("tinect-passkeys-widget-recent",()=>Promise.resolve().then(()=>(z(),T)));Shopware.Component.override("frosh-dashboard-grid",{beforeCreate(){Oe()}});Shopware.Service("privileges").addPrivilegeMappingEntry({category:"permissions",parent:"settings",key:"tinect_login_oauth_client",roles:{viewer:{privileges:["tinect_login_oauth_client:read","tinect_login_oauth_customer_key:read"],dependencies:[]},editor:{privileges:["tinect_login_oauth_client:update","tinect_login_oauth_customer_key:delete"],dependencies:["tinect_login_oauth_client.viewer"]},creator:{privileges:["tinect_login_oauth_client:create"],dependencies:["tinect_login_oauth_client.editor"]},deleter:{privileges:["tinect_login_oauth_client:delete"],dependencies:["tinect_login_oauth_client.viewer"]}}});var I=`{% block tinect_login_oauth_client_listing_page %}
<sw-page class="tinect-oauth-storefront-client-listing-page">
    {% block tinect_login_oauth_client_listing_smart_bar_header %}
    <template #smart-bar-header>
        <h2>
            {{ $tc('tinect-oauth-storefront-client.list.title') }}
        </h2>
    </template>
    {% endblock %}

    {% block tinect_login_oauth_client_listing_smart_bar_actions %}
    <template #smart-bar-actions>
        <sw-button @click="onShowConnections">
            {{ $tc('tinect-oauth-storefront-client.list.buttonConnections') }}
        </sw-button>
        <sw-button
            v-if="acl.can('tinect_login_oauth_client.creator')"
            variant="primary"
            @click="onCreateNew"
        >
            {{ $tc('tinect-oauth-storefront-client.list.buttonCreate') }}
        </sw-button>
    </template>
    {% endblock %}

    {% block tinect_login_oauth_client_listing_content %}
    <template #content>
        <sw-entity-listing
            v-if="clients"
            ref="swEntityListing"
            :items="clients"
            :columns="columns"
            :repository="repository"
            :is-loading="isLoading"
            :allow-inline-edit="false"
            detail-route="tinect.oauth.storefront.client.edit"
        >
            {% block tinect_login_oauth_client_listing_column_active %}
            <template #column-active="{ item }">
                <sw-icon
                    v-if="item.active"
                    name="regular-check-circle"
                    color="#37D046"
                ></sw-icon>
                <sw-icon
                    v-else
                    name="regular-times-circle"
                    color="#DE294C"
                ></sw-icon>
            </template>
            {% endblock %}

            {% block tinect_login_oauth_client_listing_column_provider %}
            <template #column-provider="{ item }">
                {{ $tc('tinect-oauth-storefront-client.provider.' + item.provider) }}
            </template>
            {% endblock %}
        </sw-entity-listing>
        <sw-empty-state
            v-else-if="!isLoading"
            :title="$tc('tinect-oauth-storefront-client.list.emptyState')"
        ></sw-empty-state>
    </template>
    {% endblock %}
</sw-page>
{% endblock %}`;var{Component:Re,Mixin:je}=Shopware,{Criteria:N}=Shopware.Data;Re.register("tinect-oauth-storefront-client-listing-page",{template:I,inject:["acl","repositoryFactory"],mixins:[je.getByName("listing")],data(){return{repository:null,clients:null,isLoading:!0,sortBy:"name",sortDirection:"ASC"}},metaInfo(){return{title:this.$createTitle()}},computed:{columns(){return[{property:"name",label:this.$tc("tinect-oauth-storefront-client.list.columnName"),routerLink:"tinect.oauth.storefront.client.edit",primary:!0,allowResize:!0},{property:"provider",label:this.$tc("tinect-oauth-storefront-client.list.columnProvider"),allowResize:!0},{property:"active",label:this.$tc("tinect-oauth-storefront-client.list.columnActive"),allowResize:!0}]}},created(){this.repository=this.repositoryFactory.create("tinect_login_oauth_client"),this.getList()},methods:{getList(){if(this.repository===null)return;this.isLoading=!0;let e=new N(this.page,this.limit);e.addSorting(N.sort(this.sortBy,this.sortDirection)),this.term&&e.setTerm(this.term),this.repository.search(e,Shopware.Context.api).then(t=>{this.clients=t,this.total=t.total,this.isLoading=!1})},onCreateNew(){this.$router.push({name:"tinect.oauth.storefront.client.create"})},onShowConnections(){this.$router.push({name:"tinect.oauth.storefront.client.connections"})}}});var O=`{% block tinect_login_oauth_client_edit_page %}
<sw-page class="tinect-oauth-storefront-client-edit-page">
    {% block tinect_login_oauth_client_edit_smart_bar_header %}
    <template #smart-bar-header>
        <h2>
            <template v-if="isCreateMode">
                {{ $tc('tinect-oauth-storefront-client.create.title') }}
            </template>

            <template v-else>
                {{ $tc('tinect-oauth-storefront-client.edit.title') }}
                -
                {{ client?.name }}
            </template>
        </h2>
    </template>
    {% endblock %}

    {% block tinect_login_oauth_client_edit_smart_bar_actions %}
    <template #smart-bar-actions>
        <sw-button-process
            v-if="!isCreateMode && acl.can('tinect_login_oauth_client.editor')"
            class="sw-settings-login-registration__save-action"
            :is-loading="isLoading"
            :process-success="isSaveSuccessful"
            variant="primary"
            @click="onSave"
        >
            {{ $tc('tinect-oauth-storefront-client.edit.buttonSave') }}
        </sw-button-process>
        <sw-button
            v-else-if="isCreateMode && acl.can('tinect_login_oauth_client.creator')"
            variant="primary"
            :is-loading="isLoading"
            :disabled="!client || !client.name || !client.provider"
            @click="onSave"
        >
            {{ $tc('tinect-oauth-storefront-client.create.buttonSave') }}
        </sw-button>
    </template>
    {% endblock %}

    {% block tinect_login_oauth_client_edit_content %}
    <template #content>
        <sw-card-view v-if="client">
            {% block tinect_login_oauth_client_edit_card_base %}
            <sw-card
                :title="$tc('tinect-oauth-storefront-client.edit.cardTitleBase')"
                :is-loading="isLoading"
            >
                <sw-container
                    columns="repeat(auto-fit, minmax(250px, 1fr))"
                    gap="0px 30px"
                >
                    <sw-text-field
                        v-model:value="client.name"
                        :label="$tc('tinect-oauth-storefront-client.edit.labelName')"
                        :placeholder="$tc('tinect-oauth-storefront-client.edit.labelName')"
                        :disabled="!acl.can('tinect_login_oauth_client.editor')"
                        required
                    ></sw-text-field>
                    <sw-single-select
                        v-model:value="client.provider"
                        :options="providerOptions"
                        :label="$tc('tinect-oauth-storefront-client.create.labelProvider')"
                        :placeholder="$tc('tinect-oauth-storefront-client.create.placeholderProvider')"
                        :disabled="!acl.can('tinect_login_oauth_client.editor')"
                        required
                    ></sw-single-select>
                    <sw-switch-field
                        v-model:value="client.active"
                        :label="$tc('tinect-oauth-storefront-client.edit.labelActive')"
                        :disabled="!acl.can('tinect_login_oauth_client.editor')"
                    ></sw-switch-field>
                    <sw-switch-field
                        v-model:value="client.connectOnly"
                        :label="$tc('tinect-oauth-storefront-client.edit.labelConnectOnly')"
                        :help-text="$tc('tinect-oauth-storefront-client.edit.labelConnectOnlyHelp')"
                        :disabled="!acl.can('tinect_login_oauth_client.editor')"
                    ></sw-switch-field>
                    <sw-switch-field
                        v-model:value="client.trustEmail"
                        :label="$tc('tinect-oauth-storefront-client.edit.labelTrustEmail')"
                        :help-text="$tc('tinect-oauth-storefront-client.edit.labelTrustEmailHelp')"
                        :disabled="!acl.can('tinect_login_oauth_client.editor')"
                    ></sw-switch-field>
                    <sw-switch-field
                        v-model:value="client.updateEmailOnLogin"
                        :disabled="client.trustEmail || !acl.can('tinect_login_oauth_client.editor')"
                        :label="$tc('tinect-oauth-storefront-client.edit.labelUpdateEmailOnLogin')"
                        :help-text="$tc('tinect-oauth-storefront-client.edit.labelUpdateEmailOnLoginHelp')"
                    ></sw-switch-field>
                    <sw-switch-field
                        v-model:value="client.disablePasswordLogin"
                        :label="$tc('tinect-oauth-storefront-client.edit.labelDisablePasswordLogin')"
                        :help-text="$tc('tinect-oauth-storefront-client.edit.labelDisablePasswordLoginHelp')"
                        :disabled="!acl.can('tinect_login_oauth_client.editor')"
                    ></sw-switch-field>
                    <sw-switch-field
                        v-model:value="client.hideLoginButton"
                        :label="$tc('tinect-oauth-storefront-client.edit.labelHideLoginButton')"
                        :help-text="$tc('tinect-oauth-storefront-client.edit.labelHideLoginButtonHelp')"
                        :disabled="!acl.can('tinect_login_oauth_client.editor')"
                    ></sw-switch-field>
                </sw-container>
                <sw-multi-tag-select
                    v-model:value="client.enforcedEmailDomains"
                    :label="$tc('tinect-oauth-storefront-client.edit.labelEnforcedEmailDomains')"
                    :help-text="$tc('tinect-oauth-storefront-client.edit.labelEnforcedEmailDomainsHelp')"
                    :placeholder="$tc('tinect-oauth-storefront-client.edit.placeholderEnforcedEmailDomains')"
                    :validate="validateEmailDomain"
                    :disabled="!acl.can('tinect_login_oauth_client.editor')"
                ></sw-multi-tag-select>
            </sw-card>
            {% endblock %}

            {% block tinect_login_oauth_client_edit_card_provider %}
            <sw-card
                v-if="providerSettingsComponent"
                :title="$tc('tinect-oauth-storefront-client.edit.cardTitleProviderSettings')"
                :is-loading="isLoading"
            >
                <component
                    :is="providerSettingsComponent"
                    :item="client"
                ></component>
            </sw-card>
            {% endblock %}

            {% block tinect_login_oauth_client_edit_card_danger %}
            <sw-card
                v-if="!isCreateMode && acl.can('tinect_login_oauth_client.deleter')"
                title="Danger Zone"
            >
                <sw-button
                    variant="danger"
                    @click="showDeleteModal = true"
                    :is-loading="isLoading"
                >
                    {{ $tc('tinect-oauth-storefront-client.edit.buttonDelete') }}
                </sw-button>
                <sw-confirm-modal
                    v-if="showDeleteModal"
                    type="delete"
                    :text="$tc('tinect-oauth-storefront-client.edit.deleteConfirmText')"
                    @confirm="onDelete"
                    @cancel="showDeleteModal = false"
                    @close="showDeleteModal = false"
                ></sw-confirm-modal>
            </sw-card>
            {% endblock %}
        </sw-card-view>
    </template>
    {% endblock %}
</sw-page>
{% endblock %}`;var{Component:Be,Mixin:He}=Shopware;Be.register("tinect-oauth-storefront-client-edit-page",{template:O,inject:["acl","repositoryFactory"],mixins:[He.getByName("notification")],props:{clientId:{type:String,required:!1,default:null}},data(){return{client:null,isLoading:!1,isSaveSuccessful:!1,showDeleteModal:!1,providerOptions:[{value:"github",label:this.$tc("tinect-oauth-storefront-client.provider.github")},{value:"open_id_connect",label:this.$tc("tinect-oauth-storefront-client.provider.open_id_connect")},{value:"microsoft_entra",label:this.$tc("tinect-oauth-storefront-client.provider.microsoft_entra")},{value:"google_mail",label:this.$tc("tinect-oauth-storefront-client.provider.google_mail")}]}},metaInfo(){return{title:this.$createTitle()}},computed:{isCreateMode(){return!this.clientId},repository(){return this.repositoryFactory.create("tinect_login_oauth_client")},providerSettingsComponent(){return!this.client||!this.client.provider?null:`tinect-oauth-provider-${this.client.provider.replace(/_/g,"-")}-settings`}},watch:{clientId(e){e&&this.loadClient()},"client.trustEmail"(e){e&&this.client&&(this.client.updateEmailOnLogin=!1)}},created(){this.isCreateMode?(this.client=this.repository.create(Shopware.Context.api),this.client.active=!1,this.client.connectOnly=!1,this.client.trustEmail=!1,this.client.updateEmailOnLogin=!1,this.client.disablePasswordLogin=!0,this.client.hideLoginButton=!1,this.client.enforcedEmailDomains=[],this.client.config={}):this.loadClient()},methods:{loadClient(){this.isLoading=!0,this.repository.get(this.clientId,Shopware.Context.api).then(e=>{this.client=e,this.client.config||(this.client.config={}),Array.isArray(this.client.enforcedEmailDomains)||(this.client.enforcedEmailDomains=[]),this.isLoading=!1})},onSave(){this.isCreateMode&&(!this.client.name||!this.client.provider)||(this.client.enforcedEmailDomains=this.normalizeEmailDomains(this.client.enforcedEmailDomains),this.isLoading=!0,this.isSaveSuccessful=!1,this.repository.save(this.client,Shopware.Context.api).then(()=>{if(this.isCreateMode){this.isLoading=!1,this.$router.push({name:"tinect.oauth.storefront.client.edit",params:{id:this.client.id}});return}this.isLoading=!1,this.isSaveSuccessful=!0,this.createNotificationSuccess({message:this.$tc("tinect-oauth-storefront-client.notification.saveSuccess")})}).then(()=>this.loadClient()).catch(()=>{this.isLoading=!1,this.createNotificationError({message:this.$tc("tinect-oauth-storefront-client.notification.saveError")})}))},validateEmailDomain(e){return/^@?[a-z0-9-]+(\.[a-z0-9-]+)+$/i.test(e.trim())},normalizeEmailDomains(e){if(!Array.isArray(e))return[];let t=e.map(i=>i.trim().replace(/^@/,"").toLowerCase()).filter(i=>i!=="");return[...new Set(t)]},onDelete(){this.showDeleteModal=!1,this.isLoading=!0,this.repository.delete(this.clientId,Shopware.Context.api).then(()=>{this.$router.push({name:"tinect.oauth.storefront.client.list"})}).catch(()=>{this.isLoading=!1,this.createNotificationError({message:this.$tc("tinect-oauth-storefront-client.notification.deleteError")})})}}});var M=`{% block tinect_oauth_storefront_connections_page %}
<sw-page class="tinect-oauth-storefront-connections-page">
    <template #smart-bar-header>
        <h2>
            {{ $tc('tinect-oauth-storefront-client.connections.title') }}
        </h2>
    </template>

    <template #smart-bar-actions>
        <sw-button @click="getList">
            {{ $tc('tinect-oauth-storefront-client.connections.buttonRefresh') }}
        </sw-button>
    </template>

    <template #content>
        <sw-data-grid
            v-if="connections && connections.length > 0"
            :data-source="connections"
            :columns="columns"
            :is-loading="isLoading"
            :show-settings="false"
            :show-selection="false"
            :allow-inline-edit="false"
            :sort-by="sortBy"
            :sort-direction="sortDirection"
        >
            <template #column-customer.customerNumber="{ item }">
                {{ item.customer && item.customer.customerNumber }}
            </template>

            <template #column-customer.email="{ item }">
                {{ customerLabel(item.customer) }}
            </template>

            <template #column-client.provider="{ item }">
                {{ providerLabel(item.client && item.client.provider) }}
            </template>

            <template #column-createdAt="{ item }">
                {{ dateFilter(item.createdAt, { hour: '2-digit', minute: '2-digit' }) }}
            </template>

            <template #actions="{ item }">
                <sw-context-menu-item
                    v-if="acl.can('tinect_login_oauth_client.editor')"
                    variant="danger"
                    @click="onDeleteConnection(item.id)"
                >
                    {{ $tc('tinect-oauth-storefront-client.connections.actionDisconnect') }}
                </sw-context-menu-item>
            </template>
        </sw-data-grid>
        <sw-empty-state
            v-else-if="!isLoading"
            :title="$tc('tinect-oauth-storefront-client.connections.emptyState')"
            :show-description="false"
        ></sw-empty-state>
        <sw-confirm-modal
            v-if="showDeleteModal"
            type="delete"
            :text="$tc('tinect-oauth-storefront-client.connections.deleteConfirmText')"
            @confirm="onConfirmDelete"
            @cancel="onCancelDelete"
            @close="onCancelDelete"
        ></sw-confirm-modal>
    </template>
</sw-page>
{% endblock %}`;var{Component:Ke,Mixin:R}=Shopware,{Criteria:j}=Shopware.Data;Ke.register("tinect-oauth-storefront-connections-page",{template:M,inject:["acl","repositoryFactory"],mixins:[R.getByName("listing"),R.getByName("notification")],data(){return{connections:null,isLoading:!0,sortBy:"createdAt",sortDirection:"DESC",showDeleteModal:!1,deleteConnectionId:null}},computed:{repository(){return this.repositoryFactory.create("tinect_login_oauth_customer_key")},dateFilter(){return Shopware.Filter.getByName("date")},columns(){return[{property:"customer.customerNumber",label:this.$tc("tinect-oauth-storefront-client.connections.columnCustomerNumber"),allowResize:!0},{property:"customer.email",label:this.$tc("tinect-oauth-storefront-client.connections.columnCustomer"),allowResize:!0,primary:!0},{property:"client.name",label:this.$tc("tinect-oauth-storefront-client.connections.columnClient"),allowResize:!0},{property:"client.provider",label:this.$tc("tinect-oauth-storefront-client.connections.columnProvider"),allowResize:!0},{property:"createdAt",label:this.$tc("tinect-oauth-storefront-client.connections.columnConnectedSince"),allowResize:!0}]}},created(){this.getList()},methods:{getList(){this.isLoading=!0;let e=new j(this.page,this.limit);e.addAssociation("client"),e.addAssociation("customer"),e.addSorting(j.sort(this.sortBy,this.sortDirection)),this.term&&e.setTerm(this.term),this.repository.search(e,Shopware.Context.api).then(t=>{this.connections=t,this.total=t.total,this.isLoading=!1}).catch(()=>{this.isLoading=!1})},onDeleteConnection(e){this.deleteConnectionId=e,this.showDeleteModal=!0},onConfirmDelete(){this.showDeleteModal=!1,this.isLoading=!0,this.repository.delete(this.deleteConnectionId,Shopware.Context.api).then(()=>{this.deleteConnectionId=null,this.createNotificationSuccess({message:this.$tc("tinect-oauth-storefront-client.connections.deleteSuccess")}),this.getList()}).catch(()=>{this.isLoading=!1,this.deleteConnectionId=null,this.createNotificationError({message:this.$tc("tinect-oauth-storefront-client.connections.deleteError")})})},onCancelDelete(){this.showDeleteModal=!1,this.deleteConnectionId=null},providerLabel(e){if(!e)return"";let t=`tinect-oauth-storefront-client.provider.${e}`,i=this.$tc(t);return i!==t?i:e},customerLabel(e){if(!e)return"\u2014";let t=[e.firstName,e.lastName].filter(Boolean).join(" ");return t?`${t} (${e.email})`:e.email}}});var{Module:Ge}=Shopware;Ge.register("tinect-oauth-storefront-client",{type:"plugin",name:"tinect-oauth-storefront-client.title",title:"tinect-oauth-storefront-client.title",description:"tinect-oauth-storefront-client.title",color:"#ff68b4",icon:"regular-plug",routes:{list:{component:"tinect-oauth-storefront-client-listing-page",path:"list",meta:{privilege:"tinect_login_oauth_client.viewer",parentPath:"sw.settings.index.system"}},create:{component:"tinect-oauth-storefront-client-edit-page",path:"create",meta:{privilege:"tinect_login_oauth_client.creator",parentPath:"tinect.oauth.storefront.client.list"}},edit:{component:"tinect-oauth-storefront-client-edit-page",path:"edit/:id",meta:{privilege:"tinect_login_oauth_client.editor",parentPath:"tinect.oauth.storefront.client.list"},props:{default(e){return{clientId:e.params.id}}}},connections:{component:"tinect-oauth-storefront-connections-page",path:"connections",meta:{privilege:"tinect_login_oauth_client.viewer",parentPath:"tinect.oauth.storefront.client.list"}}},settingsItem:[{name:"tinect-oauth-storefront-client",to:"tinect.oauth.storefront.client.list",label:"tinect-oauth-storefront-client.title",group:"plugins",icon:"regular-plug",privilege:"tinect_login_oauth_client.viewer"}]});var U=`<sw-card
    :title="$tc('tinect-oauth-storefront-client.customerDetail.cardTitle')"
    :is-loading="isLoading"
>
    <sw-data-grid
        v-if="connectedProviders && connectedProviders.length > 0"
        :data-source="connectedProviders"
        :columns="columns"
        :show-settings="false"
        :show-selection="false"
        :allow-inline-edit="false"
    >
        <template #column-client.provider="{ item }">
            {{ providerLabel(item.client && item.client.provider) }}
        </template>

        <template #column-createdAt="{ item }">
            {{ dateFilter(item.createdAt, { hour: '2-digit', minute: '2-digit' }) }}
        </template>

        <template #actions="{ item }">
            <sw-context-menu-item
                v-if="acl.can('tinect_login_oauth_client.editor')"
                variant="danger"
                @click="onDisconnect(item.id)"
            >
                {{ $tc('tinect-oauth-storefront-client.customerDetail.actionDisconnect') }}
            </sw-context-menu-item>
        </template>
    </sw-data-grid>
    <sw-empty-state
        v-else-if="!isLoading"
        :title="$tc('tinect-oauth-storefront-client.customerDetail.emptyState')"
        :show-description="false"
    ></sw-empty-state>
    <sw-confirm-modal
        v-if="showDeleteModal"
        type="delete"
        :text="$tc('tinect-oauth-storefront-client.customerDetail.disconnectConfirmText')"
        @confirm="onConfirmDisconnect"
        @cancel="onCancelDisconnect"
        @close="onCancelDisconnect"
    ></sw-confirm-modal>
</sw-card>`;var{Component:We,Mixin:Ve}=Shopware,{Criteria:h}=Shopware.Data;We.register("tinect-oauth-customer-connected-providers",{template:U,inject:["acl","repositoryFactory"],mixins:[Ve.getByName("notification")],props:{customerId:{type:String,required:!0}},data(){return{connectedProviders:[],isLoading:!1,showDeleteModal:!1,deleteKeyId:null}},computed:{dateFilter(){return Shopware.Filter.getByName("date")},repository(){return this.repositoryFactory.create("tinect_login_oauth_customer_key")},columns(){return[{property:"client.name",label:this.$tc("tinect-oauth-storefront-client.customerDetail.columnName"),primary:!0,allowResize:!0},{property:"client.provider",label:this.$tc("tinect-oauth-storefront-client.customerDetail.columnProvider"),allowResize:!0},{property:"createdAt",label:this.$tc("tinect-oauth-storefront-client.customerDetail.columnConnectedSince"),allowResize:!0}]}},created(){this.loadProviders()},methods:{loadProviders(){this.isLoading=!0;let e=new h;e.addFilter(h.equals("customerId",this.customerId)),e.addAssociation("client"),e.addSorting(h.sort("createdAt","ASC")),this.repository.search(e,Shopware.Context.api).then(t=>{this.connectedProviders=t,this.isLoading=!1}).catch(()=>{this.isLoading=!1})},onDisconnect(e){this.deleteKeyId=e,this.showDeleteModal=!0},onConfirmDisconnect(){this.showDeleteModal=!1,this.isLoading=!0,this.repository.delete(this.deleteKeyId,Shopware.Context.api).then(()=>{this.deleteKeyId=null,this.createNotificationSuccess({message:this.$tc("tinect-oauth-storefront-client.customerDetail.disconnectSuccess")}),this.loadProviders()}).catch(()=>{this.isLoading=!1,this.deleteKeyId=null,this.createNotificationError({message:this.$tc("tinect-oauth-storefront-client.customerDetail.disconnectError")})})},onCancelDisconnect(){this.showDeleteModal=!1,this.deleteKeyId=null},providerLabel(e){let t=`tinect-oauth-storefront-client.provider.${e}`,i=this.$tc(t);return i!==t?i:e}}});var B=`{% block sw_customer_detail_base_info_holder %}
{% parent() %}

<tinect-oauth-customer-connected-providers
    v-if="customer && customer.id && acl.can('tinect_login_oauth_client.viewer')"
    :customer-id="customer.id"
></tinect-oauth-customer-connected-providers>
{% endblock %}`;Shopware.Component.override("sw-customer-detail-base",{template:B,inject:["acl"]});var H=`{% block tinect_oauth_provider_github_settings %}
<div class="tinect-oauth-provider-github-settings">
    <sw-container
        columns="repeat(auto-fit, minmax(250px, 1fr))"
        gap="0px 30px"
    >
        <sw-text-field
            v-model:value="item.config.clientId"
            label="Client ID"
            placeholder="GitHub OAuth App Client ID"
            required
        ></sw-text-field>
        <sw-password-field
            v-model:value="item.config.clientSecret"
            label="Client Secret"
            placeholder="GitHub OAuth App Client Secret"
            required
        ></sw-password-field>
    </sw-container>
    <sw-container
        columns="1fr"
        gap="0px 30px"
        style="margin-top: 16px;"
    >
        <sw-text-field-deprecated
            :value="callbackUrl"
            label="Authorization callback URL"
            :disabled="true"
            :copyable="true"
            :copyable-tooltip="true"
        ></sw-text-field-deprecated>
    </sw-container>
</div>
{% endblock %}`;var{Component:Xe}=Shopware;Xe.register("tinect-oauth-provider-github-settings",{template:H,props:{item:{required:!0}},computed:{callbackUrl(){return`${window.location.origin}/account/oauth/${this.item.id}/callback`}}});var q=`{% block tinect_oauth_provider_open_id_connect_settings %}
<div class="tinect-oauth-provider-open-id-connect-settings">
    <sw-container
        columns="repeat(auto-fit, minmax(250px, 1fr))"
        gap="0px 30px"
    >
        <sw-text-field
            v-model:value="item.config.clientId"
            label="Client ID"
            placeholder="OIDC Client ID"
            required
        ></sw-text-field>
        <sw-password-field
            v-model:value="item.config.clientSecret"
            label="Client Secret"
            placeholder="OIDC Client Secret"
            required
        ></sw-password-field>
    </sw-container>
    <sw-container
        columns="1fr"
        gap="0px 30px"
    >
        <sw-text-field
            v-model:value="item.config.discoveryDocumentUrl"
            label="Discovery Document URL"
            placeholder="https://accounts.example.com/.well-known/openid-configuration"
            help-text="If provided, the authorization, token and userinfo endpoints will be fetched automatically."
        ></sw-text-field>
    </sw-container>
    <sw-container
        columns="repeat(auto-fit, minmax(250px, 1fr))"
        gap="0px 30px"
    >
        <sw-text-field
            v-model:value="item.config.authorization_endpoint"
            label="Authorization Endpoint"
            placeholder="https://accounts.example.com/authorize"
            help-text="Leave empty to use the discovery document."
        ></sw-text-field>
        <sw-text-field
            v-model:value="item.config.token_endpoint"
            label="Token Endpoint"
            placeholder="https://accounts.example.com/token"
            help-text="Leave empty to use the discovery document."
        ></sw-text-field>
        <sw-text-field
            v-model:value="item.config.userinfo_endpoint"
            label="Userinfo Endpoint"
            placeholder="https://accounts.example.com/userinfo"
            help-text="Leave empty to use the discovery document."
        ></sw-text-field>
    </sw-container>
    <sw-container
        columns="1fr"
        gap="0px 30px"
    >
        <sw-text-field
            v-model:value="item.config.scopes"
            label="Scopes"
            placeholder="openid email profile"
            help-text="Space-separated list of scopes. Defaults to: openid email profile"
        ></sw-text-field>
    </sw-container>
    <sw-text-field
        v-model:value="item.config.prompt"
        :label="$tc('tinect-oauth-storefront-client.edit.labelPrompt')"
        :help-text="$tc('tinect-oauth-storefront-client.edit.labelPromptHelp')"
        placeholder="select_account"
    ></sw-text-field>
</div>
{% endblock %}`;var{Component:et}=Shopware;et.register("tinect-oauth-provider-open-id-connect-settings",{template:q,props:{item:{required:!0}}});var K=`{% block tinect_oauth_provider_microsoft_entra_settings %}
<div class="tinect-oauth-provider-microsoft-entra-settings">
    <sw-container
        columns="repeat(auto-fit, minmax(250px, 1fr))"
        gap="0px 30px"
    >
        <sw-text-field
            v-model:value="item.config.tenantId"
            label="Tenant ID"
            placeholder="xxxxxxxx-xxxx-xxxx-xxxx-xxxxxxxxxxxx"
            required
        ></sw-text-field>
        <sw-text-field
            v-model:value="item.config.clientId"
            label="Client ID"
            placeholder="xxxxxxxx-xxxx-xxxx-xxxx-xxxxxxxxxxxx"
            required
        ></sw-text-field>
        <sw-password-field
            v-model:value="item.config.clientSecret"
            label="Client Secret"
            placeholder="Microsoft Entra Client Secret"
            required
        ></sw-password-field>
    </sw-container>
    <sw-container
        columns="1fr"
        gap="0px 30px"
        style="margin-top: 16px;"
    >
        <sw-text-field-deprecated
            :value="callbackUrl"
            label="Redirect URI"
            :disabled="true"
            :copyable="true"
            :copyable-tooltip="true"
        ></sw-text-field-deprecated>
    </sw-container>
</div>
{% endblock %}`;var{Component:it}=Shopware;it.register("tinect-oauth-provider-microsoft-entra-settings",{template:K,props:{item:{required:!0}},computed:{callbackUrl(){return`${window.location.origin}/account/oauth/${this.item.id}/callback`}}});var G=`{% block tinect_oauth_provider_google_mail_settings %}
<div class="tinect-oauth-provider-google-mail-settings">
    <sw-container
        columns="repeat(auto-fit, minmax(250px, 1fr))"
        gap="0px 30px"
    >
        <sw-text-field
            v-model:value="item.config.clientId"
            label="Client ID"
            placeholder="Google OAuth2 Client ID"
            required
        ></sw-text-field>
        <sw-password-field
            v-model:value="item.config.clientSecret"
            label="Client Secret"
            placeholder="Google OAuth2 Client Secret"
            required
        ></sw-password-field>
    </sw-container>
    <sw-container
        columns="1fr"
        gap="0px 30px"
        style="margin-top: 16px;"
    >
        <sw-text-field-deprecated
            :value="callbackUrl"
            label="Authorized redirect URI"
            :disabled="true"
            :copyable="true"
            :copyable-tooltip="true"
        ></sw-text-field-deprecated>
    </sw-container>
    <sw-text-field
        v-model:value="item.config.prompt"
        :label="$tc('tinect-oauth-storefront-client.edit.labelPrompt')"
        :help-text="$tc('tinect-oauth-storefront-client.edit.labelPromptHelp')"
        placeholder="select_account"
    ></sw-text-field>
</div>
{% endblock %}`;var{Component:st}=Shopware;st.register("tinect-oauth-provider-google-mail-settings",{template:G,props:{item:{required:!0}},computed:{callbackUrl(){return`${window.location.origin}/account/oauth/${this.item.id}/callback`}}});var{ApiService:g}=Shopware.Classes,l=class extends g{constructor(t,i,s="_action/tinect-2fa"){super(t,i,s)}getCustomerStatus(t){return this.sendRequest("get",`customer/${t}/status`)}removeCustomerSecret(t){return this.sendRequest("delete",`customer/${t}/secret`)}removeCustomerTrustedDevices(t){return this.sendRequest("delete",`customer/${t}/trusted-devices`)}getDashboard(t,i={}){return this.httpClient.get(`${this.getApiBasePath()}/dashboard/${t}`,{params:Object.fromEntries(Object.entries(i).filter(([,s])=>s!=null)),headers:this.getBasicHeaders()}).then(s=>g.handleResponse(s))}sendRequest(t,i,s=void 0){return this.httpClient.request({method:t,url:`${this.getApiBasePath()}/${i}`,data:s,headers:this.getBasicHeaders()}).then(Le=>g.handleResponse(Le))}};var Z={"tinect-login-2fa":{customer:{method:{totp:"Aktiv \u2013 App (TOTP)",email:"Aktiv \u2013 E-Mail","email-forced":"Aktiv \u2013 E-Mail (erzwungen)",none:"Inaktiv"},"trusted-devices":{title:"Vertrauensw\xFCrdige Ger\xE4te",count:"Keine | 1 Ger\xE4t | {count} Ger\xE4te",revoke:"Alle widerrufen",revoked:"Alle vertrauensw\xFCrdigen Ger\xE4te des Kunden wurden widerrufen."},title:"Zwei-Faktor-Authentifizierung",disable:"2FA deaktivieren"},dashboard:{group:"Zwei-Faktor-Authentifizierung",salesChannel:"Verkaufskanal",salesChannelHelp:"Nur Kunden dieses Verkaufskanals ber\xFCcksichtigen. Leer lassen f\xFCr alle Verkaufskan\xE4le.",loadError:"Die Daten konnten nicht geladen werden.",range:{"7Days":"Letzte 7 Tage","30Days":"Letzte 30 Tage","90Days":"Letzte 90 Tage","180Days":"Letzte 180 Tage","360Days":"Letzte 360 Tage"},method:{totp:"App (TOTP)",email:"E-Mail"},summary:{label:"2FA-Nutzung",description:"Durch 2FA gesch\xFCtzte Kunden nach Methode",protected:"Gesch\xFCtzte Kunden",share:"{rate} von {total} Kunden",totp:"App (TOTP)",email:"E-Mail (gew\xE4hlt)",enforced:"E-Mail (erzwungen)",enforcedHint:"Ohne eigene Einrichtung"},activated:{label:"2FA-Aktivierungen",description:"Eingerichtete Apps und gew\xE4hlte E-Mail-Codes pro Tag",breakdown:"{totp} App \xB7 {email} E-Mail",seriesTotp:"App (TOTP)",seriesEmail:"E-Mail"},recent:{label:"Zuletzt aktivierte 2FA",description:"Die Kunden, die zuletzt eine App eingerichtet oder E-Mail-Codes gew\xE4hlt haben",limit:"Anzahl der Eintr\xE4ge",columnCustomer:"Kunde",columnMethod:"Methode",columnCreatedAt:"Aktiviert am",empty:"Es hat noch kein Kunde 2FA aktiviert."}}}};var W={"tinect-login-2fa":{customer:{method:{totp:"Active \u2013 app (TOTP)",email:"Active \u2013 e-mail","email-forced":"Active \u2013 e-mail (enforced)",none:"Inactive"},"trusted-devices":{title:"Trusted devices",count:"None | 1 device | {count} devices",revoke:"Revoke all",revoked:"All trusted devices of the customer have been revoked."},title:"Two factor authentication",disable:"Disable 2FA"},dashboard:{group:"Two-factor authentication",salesChannel:"Sales channel",salesChannelHelp:"Only count customers of this sales channel. Leave empty for all sales channels.",loadError:"The data could not be loaded.",range:{"7Days":"Last 7 days","30Days":"Last 30 days","90Days":"Last 90 days","180Days":"Last 180 days","360Days":"Last 360 days"},method:{totp:"App (TOTP)",email:"E-mail"},summary:{label:"2FA usage",description:"Customers protected by 2FA per method",protected:"Protected customers",share:"{rate} of {total} customers",totp:"App (TOTP)",email:"E-mail (chosen)",enforced:"E-mail (enforced)",enforcedHint:"Without own setup"},activated:{label:"2FA activations",description:"Apps set up and e-mail codes chosen per day",breakdown:"{totp} app \xB7 {email} e-mail",seriesTotp:"App (TOTP)",seriesEmail:"E-mail"},recent:{label:"Recently activated 2FA",description:"The customers who most recently set up an app or chose e-mail codes",limit:"Number of entries",columnCustomer:"Customer",columnMethod:"Method",columnCreatedAt:"Activated at",empty:"No customer has activated 2FA yet."}}}};var V={"tinect-login-2fa":{customer:{method:{totp:"Active \u2013 application (TOTP)",email:"Active \u2013 e-mail","email-forced":"Active \u2013 e-mail (obligatoire)",none:"Inactive"},"trusted-devices":{title:"Appareils de confiance",count:"Aucun | 1 appareil | {count} appareils",revoke:"Tout r\xE9voquer",revoked:"Tous les appareils de confiance du client ont \xE9t\xE9 r\xE9voqu\xE9s."},title:"Authentification \xE0 deux facteurs (2FA)",disable:"D\xE9sactiver 2FA"},dashboard:{group:"Authentification \xE0 deux facteurs",salesChannel:"Canal de vente",salesChannelHelp:"Ne compter que les clients de ce canal de vente. Laisser vide pour tous les canaux de vente.",loadError:"Les donn\xE9es n'ont pas pu \xEAtre charg\xE9es.",range:{"7Days":"7 derniers jours","30Days":"30 derniers jours","90Days":"90 derniers jours","180Days":"180 derniers jours","360Days":"360 derniers jours"},method:{totp:"Application (TOTP)",email:"E-mail"},summary:{label:"Utilisation de la 2FA",description:"Clients prot\xE9g\xE9s par la 2FA par m\xE9thode",protected:"Clients prot\xE9g\xE9s",share:"{rate} de {total} clients",totp:"Application (TOTP)",email:"E-mail (choisi)",enforced:"E-mail (obligatoire)",enforcedHint:"Sans configuration propre"},activated:{label:"Activations 2FA",description:"Applications configur\xE9es et codes par e-mail choisis par jour",breakdown:"{totp} application \xB7 {email} e-mail",seriesTotp:"Application (TOTP)",seriesEmail:"E-mail"},recent:{label:"2FA r\xE9cemment activ\xE9e",description:"Les clients qui ont r\xE9cemment configur\xE9 une application ou choisi les codes par e-mail",limit:"Nombre d'entr\xE9es",columnCustomer:"Client",columnMethod:"M\xE9thode",columnCreatedAt:"Activ\xE9e le",empty:"Aucun client n'a encore activ\xE9 la 2FA."}}}};var J={"tinect-login-2fa":{customer:{method:{totp:"Actief \u2013 app (TOTP)",email:"Actief \u2013 e-mail","email-forced":"Actief \u2013 e-mail (verplicht)",none:"Inactief"},"trusted-devices":{title:"Vertrouwde apparaten",count:"Geen | 1 apparaat | {count} apparaten",revoke:"Alle intrekken",revoked:"Alle vertrouwde apparaten van de klant zijn ingetrokken."},title:"Twee-factorauthenticatie",disable:"Zet 2FA uit"},dashboard:{group:"Tweestapsverificatie",salesChannel:"Verkoopkanaal",salesChannelHelp:"Alleen klanten van dit verkoopkanaal meetellen. Leeg laten voor alle verkoopkanalen.",loadError:"De gegevens konden niet worden geladen.",range:{"7Days":"Laatste 7 dagen","30Days":"Laatste 30 dagen","90Days":"Laatste 90 dagen","180Days":"Laatste 180 dagen","360Days":"Laatste 360 dagen"},method:{totp:"App (TOTP)",email:"E-mail"},summary:{label:"2FA-gebruik",description:"Met 2FA beveiligde klanten per methode",protected:"Beveiligde klanten",share:"{rate} van {total} klanten",totp:"App (TOTP)",email:"E-mail (gekozen)",enforced:"E-mail (verplicht)",enforcedHint:"Zonder eigen instelling"},activated:{label:"2FA-activeringen",description:"Ingestelde apps en gekozen e-mailcodes per dag",breakdown:"{totp} app \xB7 {email} e-mail",seriesTotp:"App (TOTP)",seriesEmail:"E-mail"},recent:{label:"Recent geactiveerde 2FA",description:"De klanten die het laatst een app hebben ingesteld of e-mailcodes hebben gekozen",limit:"Aantal items",columnCustomer:"Klant",columnMethod:"Methode",columnCreatedAt:"Geactiveerd op",empty:"Nog geen enkele klant heeft 2FA geactiveerd."}}}};var Q={"tinect-login-2fa":{customer:{method:{totp:"Aktywne \u2013 aplikacja (TOTP)",email:"Aktywne \u2013 e-mail","email-forced":"Aktywne \u2013 e-mail (wymuszone)",none:"Nieaktywne"},"trusted-devices":{title:"Zaufane urz\u0105dzenia",count:"Brak | 1 urz\u0105dzenie | {count} urz\u0105dze\u0144",revoke:"Odwo\u0142aj wszystkie",revoked:"Wszystkie zaufane urz\u0105dzenia klienta zosta\u0142y odwo\u0142ane."},title:"Uwierzytelnianie dwusk\u0142adnikowe",disable:"Wy\u0142\u0105cz 2FA"},dashboard:{group:"Uwierzytelnianie dwusk\u0142adnikowe",salesChannel:"Kana\u0142 sprzeda\u017Cy",salesChannelHelp:"Uwzgl\u0119dniaj tylko klient\xF3w tego kana\u0142u sprzeda\u017Cy. Pozostaw puste dla wszystkich kana\u0142\xF3w.",loadError:"Nie uda\u0142o si\u0119 za\u0142adowa\u0107 danych.",range:{"7Days":"Ostatnie 7 dni","30Days":"Ostatnie 30 dni","90Days":"Ostatnie 90 dni","180Days":"Ostatnie 180 dni","360Days":"Ostatnie 360 dni"},method:{totp:"Aplikacja (TOTP)",email:"E-mail"},summary:{label:"Wykorzystanie 2FA",description:"Klienci chronieni 2FA wed\u0142ug metody",protected:"Chronieni klienci",share:"{rate} z {total} klient\xF3w",totp:"Aplikacja (TOTP)",email:"E-mail (wybrany)",enforced:"E-mail (wymuszony)",enforcedHint:"Bez w\u0142asnej konfiguracji"},activated:{label:"Aktywacje 2FA",description:"Skonfigurowane aplikacje i wybrane kody e-mail dziennie",breakdown:"{totp} aplikacja \xB7 {email} e-mail",seriesTotp:"Aplikacja (TOTP)",seriesEmail:"E-mail"},recent:{label:"Ostatnio aktywowane 2FA",description:"Klienci, kt\xF3rzy ostatnio skonfigurowali aplikacj\u0119 lub wybrali kody e-mail",limit:"Liczba wpis\xF3w",columnCustomer:"Klient",columnMethod:"Metoda",columnCreatedAt:"Aktywowano",empty:"\u017Baden klient nie aktywowa\u0142 jeszcze 2FA."}}}};var u="tinect-2fa",f={name:"salesChannelId",type:"entity",entity:"sales_channel",label:"tinect-login-2fa.dashboard.salesChannel",helpText:"tinect-login-2fa.dashboard.salesChannelHelp",default:null},pe=!1;function wt(){let e=Shopware.FroshDashboard;pe||!e||(pe=!0,e.registerGroup({id:u,label:"tinect-login-2fa.dashboard.group",position:41}),e.registerWidget({id:"tinect-2fa-widget-summary",label:"tinect-login-2fa.dashboard.summary.label",description:"tinect-login-2fa.dashboard.summary.description",icon:"regular-shield",component:"tinect-2fa-widget-summary",defaultSize:"medium",supportedSizes:["small","medium","large","full"],group:u,acl:["customer.viewer"],settings:[f]}),e.registerWidget({id:"tinect-2fa-widget-activated",label:"tinect-login-2fa.dashboard.activated.label",description:"tinect-login-2fa.dashboard.activated.description",icon:"regular-chart-line",component:"tinect-2fa-widget-activated",defaultSize:"medium",supportedSizes:["medium","large","full"],group:u,acl:["customer.viewer"],settings:[f]}),e.registerWidget({id:"tinect-2fa-widget-recent",label:"tinect-login-2fa.dashboard.recent.label",description:"tinect-login-2fa.dashboard.recent.description",icon:"regular-list",component:"tinect-2fa-widget-recent",defaultSize:"large",supportedSizes:["medium","large","full"],group:u,acl:["customer.viewer"],settings:[f,{name:"limit",type:"select",label:"tinect-login-2fa.dashboard.recent.limit",default:10,options:[{value:5,label:"5"},{value:10,label:"10"},{value:20,label:"20"},{value:50,label:"50"}]}]}))}Shopware.Component.register("tinect-2fa-widget-summary",()=>Promise.resolve().then(()=>(ie(),te)));Shopware.Component.register("tinect-2fa-widget-activated",()=>Promise.resolve().then(()=>(re(),oe)));Shopware.Component.register("tinect-2fa-widget-recent",()=>Promise.resolve().then(()=>(ue(),me)));Shopware.Component.override("frosh-dashboard-grid",{beforeCreate(){wt()}});Shopware.Application.addServiceProvider("tinectLogin2faService",e=>{let t=Shopware.Application.getContainer("init");return new l(t.httpClient,e.loginService)});Shopware.Component.getComponentRegistry().has("sw-customer-base-info")&&Shopware.Component.override("sw-customer-base-info",()=>Promise.resolve().then(()=>(we(),fe)));Shopware.Locale.extend("de-DE",Z);Shopware.Locale.extend("en-GB",W);Shopware.Locale.extend("fr-FR",V);Shopware.Locale.extend("nl-NL",J);Shopware.Locale.extend("pl-PL",Q);Shopware.Application.addServiceProvider("tinectPasskeyApiService",e=>{let t=Shopware.Application.getContainer("init");return new r(t.httpClient,e.loginService)});Shopware.Component.register("tinect-passkey-customer-card",()=>Promise.resolve().then(()=>(ke(),ve)));Shopware.Component.override("sw-customer-detail-base",()=>Promise.resolve().then(()=>(De(),Ce)));Shopware.Locale.extend("de-DE",w);Shopware.Locale.extend("en-GB",y);})();
