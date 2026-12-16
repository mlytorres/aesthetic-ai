<div class="baa-agreement">
    <h2>HIPAA BUSINESS ASSOCIATE AGREEMENT (Version {{ $version ?? '1.0' }})</h2>

    <p>
        This HIPAA Business Associate Agreement (&ldquo;Agreement&rdquo;) is entered into as of the Execution Date set forth below (&ldquo;Effective Date&rdquo;) by and between
        <strong>{{ $coveredEntityName }}</strong>, located at <strong>{{ $coveredEntityAddress }}</strong> (&ldquo;Covered Entity&rdquo;), and
        <strong>{{ $businessAssociateName }}</strong>, located at <strong>{{ $businessAssociateAddress }}</strong> (&ldquo;Business Associate&rdquo;).
        Covered Entity and Business Associate may each be referred to herein as a &ldquo;Party&rdquo; and collectively as the &ldquo;Parties.&rdquo;
    </p>

    <p>
        WHEREAS, Covered Entity engages Business Associate to provide software-as-a-service patient intake, clinical workflow, computer-vision assessment, and related platform services (collectively, the &ldquo;Services&rdquo;); and
        WHEREAS, in connection with the Services, Business Associate may create, receive, maintain, or transmit Protected Health Information (&ldquo;PHI&rdquo;), including Electronic Protected Health Information (&ldquo;ePHI&rdquo;), on behalf of Covered Entity; and
        WHEREAS, the Parties intend to protect the privacy and security of PHI in compliance with the Health Insurance Portability and Accountability Act of 1996 (&ldquo;HIPAA&rdquo;), the Health Information Technology for Economic and Clinical Health Act (&ldquo;HITECH Act&rdquo;), and their implementing regulations at 45 CFR Parts 160 and 164 (the &ldquo;HIPAA Rules&rdquo;).
    </p>

    <h3>1. Definitions</h3>
    <p>
        Capitalized terms used but not otherwise defined in this Agreement have the meanings ascribed to them under the HIPAA Rules, including &ldquo;Breach,&rdquo; &ldquo;Business Associate,&rdquo; &ldquo;Covered Entity,&rdquo; &ldquo;Designated Record Set,&rdquo; &ldquo;Electronic Protected Health Information,&rdquo; &ldquo;Individual,&rdquo; &ldquo;Protected Health Information,&rdquo; &ldquo;Required by Law,&rdquo; &ldquo;Secretary,&rdquo; &ldquo;Security Incident,&rdquo; &ldquo;Subcontractor,&rdquo; and &ldquo;Unsecured Protected Health Information.&rdquo;
    </p>

    <h3>2. Obligations and Activities of Business Associate</h3>
    <p>Business Associate agrees to:</p>
    <ul>
        <li>Not use or disclose PHI other than as permitted or required by this Agreement, the underlying Services terms, or as Required by Law.</li>
        <li>Implement and maintain appropriate administrative, physical, and technical safeguards in accordance with the HIPAA Security Rule (45 CFR Part 164, Subpart C) to prevent the unauthorized use or disclosure of PHI and to protect the confidentiality, integrity, and availability of ePHI.</li>
        <li>Ensure that any Subcontractor that creates, receives, maintains, or transmits PHI on behalf of Business Associate enters into a written business associate agreement imposing substantially the same restrictions, conditions, and safeguard requirements as apply to Business Associate under this Agreement.</li>
        <li>Mitigate, to the extent practicable, any harmful effect that is known to Business Associate of a use or disclosure of PHI by Business Associate in violation of the requirements of this Agreement.</li>
        <li>Make its internal practices, books, and records relating to the use and disclosure of PHI received from, or created or received by Business Associate on behalf of, Covered Entity available to the Secretary of the U.S. Department of Health and Human Services for purposes of determining Covered Entity&rsquo;s compliance with the HIPAA Rules.</li>
    </ul>

    <h3>3. Permitted Uses and Disclosures of PHI</h3>
    <p>
        Business Associate may use or disclose PHI only as reasonably necessary to perform the Services for Covered Entity, as expressly permitted by this Agreement, or as Required by Law. Business Associate may use PHI for its proper management and administration or to carry out its legal responsibilities, provided that any disclosures for such purposes are Required by Law or Business Associate obtains reasonable assurances from the recipient that the PHI will remain confidential and be used or further disclosed only as Required by Law or for the purpose for which it was disclosed. Business Associate may de-identify PHI in strict accordance with 45 CFR &sect; 164.514(a)&ndash;(c) only to the extent permitted by the Services terms.
    </p>

    <h3>4. Safeguards, Encryption &amp; Audit Controls</h3>
    <p>
        Business Associate shall maintain tenant-isolated access controls, encryption of PHI in transit (TLS 1.2+) and at rest (AES-256 / KMS-backed storage), immutable audit logging of PHI access, role-based access enforcement, and multi-factor authentication requirements for privileged clinic roles. Covered Entity remains responsible for managing its authorized clinic users, configuring appropriate role permissions, and reviewing clinic notifications.
    </p>

    <h3>5. Reporting of Unauthorized Uses, Security Incidents &amp; Breaches</h3>
    <p>
        Business Associate shall report to Covered Entity any use or disclosure of PHI not provided for by this Agreement of which it becomes aware, including Breaches of Unsecured PHI as required by 45 CFR &sect; 164.410, and any successful Security Incident, without unreasonable delay and in no case later than ten (10) business days after discovery (or such shorter period required by applicable law). The Parties agree that this Section constitutes ongoing notice with respect to routine, unsuccessful Security Incidents (such as port scans, pings, or blocked login attempts) that do not result in unauthorized access, use, disclosure, modification, or destruction of PHI.
    </p>

    <h3>6. Subcontractors</h3>
    <p>
        In accordance with 45 CFR &sect;&sect; 164.502(e)(1)(ii) and 164.308(b)(2), Business Associate shall ensure that any Subcontractors that create, receive, maintain, or transmit PHI on behalf of Business Associate agree in writing to the same restrictions, conditions, and Security Rule requirements that apply to Business Associate with respect to such information.
    </p>

    <h3>7. Individual Rights (Access, Amendment &amp; Accounting)</h3>
    <p>
        To the extent Business Associate maintains PHI in a Designated Record Set, Business Associate shall provide Covered Entity with reasonable access to such PHI or make available mechanisms for Covered Entity to export or amend such PHI so Covered Entity can fulfill requests under 45 CFR &sect;&sect; 164.524 and 164.526. Business Associate shall also document disclosures of PHI as required for Covered Entity to respond to a request for an accounting of disclosures under 45 CFR &sect; 164.528.
    </p>

    <h3>8. Term and Termination</h3>
    <p>
        This Agreement becomes effective on the Effective Date and remains in effect until all underlying Services subscriptions terminate or this Agreement is terminated for cause. Upon Covered Entity&rsquo;s written notice of a material breach of this Agreement by Business Associate, Business Associate shall have thirty (30) days to cure the breach; if cure is not possible, Covered Entity may terminate this Agreement and the underlying Services.
    </p>

    <h3>9. Return or Destruction of PHI Upon Termination</h3>
    <p>
        Upon termination of this Agreement for any reason, Business Associate shall, if feasible, return or securely destroy all PHI received from, or created or received on behalf of, Covered Entity. If return or destruction is infeasible (for example, due to statutory retention or immutable backup cycles), Business Associate shall extend the protections of this Agreement to such retained PHI and limit further uses and disclosures to those purposes that make return or destruction infeasible.
    </p>

    <h3>10. Miscellaneous &amp; Electronic Execution</h3>
    <p>
        In the event of an inconsistency between the provisions of this Agreement and the underlying Services terms relating to PHI, the provisions of this Agreement shall control. Each Party consents to electronic execution and retention of this Agreement pursuant to the federal Electronic Signatures in Global and National Commerce Act (ESIGN, 15 U.S.C. &sect; 7001 et seq.) and the Uniform Electronic Transactions Act (UETA), and agrees that electronic signatures, audit timestamps, and cryptographic hashes recorded upon execution carry the same legal force and effect as original handwritten signatures.
    </p>
</div>
